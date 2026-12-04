'use strict';

const byId = (id) => document.getElementById(id);
const searchForm = byId('search-form');
const query = byId('query');
const books = byId('books');
const status = byId('status');
const more = byId('more');
const bookDialog = byId('book-dialog');
const staffDialog = byId('staff-dialog');
const staffButton = byId('staff-button');
const loginForm = byId('login-form');
const addForm = byId('add-form');
const staffMessage = byId('staff-message');
const pageSize = 12;
let results = [];
let shown = 0;
let activeSearch;
let activeBook;

async function request(path, options = {}) {
    const response = await fetch(path, options);
    const data = await response.json();
    if (!response.ok) {
        const error = new Error(data.message || data.error);
        error.status = response.status;
        throw error;
    }
    return data;
}

function sendJson(path, data) {
    return request(path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
    });
}

function element(tag, value, className = '') {
    const node = document.createElement(tag);
    node.textContent = value;
    if (className) node.className = className;
    return node;
}

function appendPage() {
    for (const book of results.slice(shown, shown + pageSize)) {
        const card = element('button', '', 'book-card');
        card.type = 'button';
        const count = book.available_copies;
        card.append(
            element('strong', book.title),
            element('span', book.author, 'author'),
            element('span', count > 0 ? `В наличии · ${count}` : 'Нет в наличии', count > 0 ? 'stock' : 'stock empty'),
        );
        card.addEventListener('click', () => showBook(book.id));
        books.append(card);
    }
    shown = books.childElementCount;
    more.hidden = shown >= results.length;
}

async function loadBooks() {
    activeSearch?.abort();
    const controller = new AbortController();
    activeSearch = controller;
    const term = query.value.trim();
    status.textContent = 'Загрузка каталога…';
    books.replaceChildren();
    more.hidden = true;
    try {
        const rows = await request(`/books?q=${encodeURIComponent(term)}`, { signal: controller.signal });
        if (controller.signal.aborted) return;
        results = rows;
        shown = 0;
        status.textContent = rows.length > 0 ? `Книг найдено: ${rows.length}`
            : term ? 'По этому запросу ничего не найдено.' : 'В каталоге пока нет книг.';
        appendPage();
    } catch (error) {
        if (error.name !== 'AbortError') status.textContent = 'Не удалось загрузить каталог. Попробуйте ещё раз.';
    }
}

async function showBook(id) {
    activeBook?.abort();
    const controller = new AbortController();
    activeBook = controller;
    const title = byId('book-title');
    const message = byId('book-message');
    const fields = byId('book-fields');
    title.textContent = 'Карточка книги';
    message.textContent = 'Загрузка…';
    fields.replaceChildren();
    bookDialog.showModal();
    try {
        const book = await request(`/books/${encodeURIComponent(id)}`, { signal: controller.signal });
        if (controller.signal.aborted) return;
        title.textContent = book.title;
        message.textContent = '';
        for (const [label, value] of [
            ['Автор', book.author], ['Год издания', book.publication_year], ['Категория', book.category],
            ['Всего экземпляров', book.total_copies], ['Доступно', book.available_copies],
        ]) {
            fields.append(element('dt', label), element('dd', value ?? 'Не указано'));
        }
    } catch (error) {
        if (error.name === 'AbortError') return;
        message.textContent = error.status === 404 ? 'Книга больше недоступна.' : 'Не удалось загрузить карточку.';
    }
}

function setStaffMode(signedIn) {
    loginForm.hidden = signedIn;
    addForm.hidden = !signedIn;
    byId('staff-title').textContent = signedIn ? 'Добавить книгу' : 'Вход библиотекаря';
    staffButton.textContent = signedIn ? 'Добавить книгу' : 'Вход библиотекаря';
}

staffButton.addEventListener('click', () => {
    staffMessage.textContent = '';
    staffDialog.showModal();
});

loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = loginForm.querySelector('button');
    submit.disabled = true;
    staffMessage.textContent = 'Выполняется вход…';
    try {
        await sendJson('/librarian/login', Object.fromEntries(new FormData(loginForm)));
        loginForm.reset();
        setStaffMode(true);
        staffMessage.textContent = '';
        if (staffDialog.open) addForm.elements.title.focus();
    } catch (error) {
        staffMessage.textContent = error.status === 401 ? 'Неверный логин или пароль.' : 'Не удалось выполнить вход.';
    } finally {
        submit.disabled = false;
    }
});

addForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = addForm.querySelector('button');
    submit.disabled = true;
    staffMessage.textContent = 'Книга сохраняется…';
    const input = Object.fromEntries(new FormData(addForm));
    input.total_copies = Number(input.total_copies);
    try {
        const book = await sendJson('/books', input);
        addForm.reset();
        staffMessage.textContent = `Книга «${book.title}» добавлена.`;
        await loadBooks();
    } catch (error) {
        if (error.status === 401) {
            setStaffMode(false);
            staffMessage.textContent = 'Сессия истекла. Войдите снова.';
            if (staffDialog.open) loginForm.elements.username.focus();
        } else {
            staffMessage.textContent = error.status === 400 ? 'Проверьте название, автора и количество экземпляров.'
                : 'Не удалось добавить книгу. Попробуйте ещё раз.';
        }
    } finally {
        submit.disabled = false;
    }
});

searchForm.addEventListener('submit', (event) => {
    event.preventDefault();
    loadBooks();
});
more.addEventListener('click', appendPage);
bookDialog.addEventListener('close', () => activeBook?.abort());
request('/librarian/session').then(() => setStaffMode(true)).catch(() => setStaffMode(false));
loadBooks();
