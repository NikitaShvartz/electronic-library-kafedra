\set ON_ERROR_STOP on

DO $$
BEGIN
    IF current_database() <> 'library_performance' THEN
        RAISE EXCEPTION 'Use the dedicated library_performance database';
    END IF;
    IF EXISTS (SELECT 1 FROM books) THEN
        RAISE EXCEPTION 'The performance catalog must be empty before seeding';
    END IF;
END $$;

INSERT INTO books (title, author, publication_year, category, total_copies, available_copies)
SELECT
    (ARRAY['Collected works', 'Selected essays', 'Introduction to literature',
           'Readings and commentary', 'Modern classics'])[1 + n % 5] || ' Vol. ' || (1 + n / 5),
    CASE WHEN n % 1000 = 0 THEN 'Fyodor Dostoevsky'
         ELSE (ARRAY['Alexander Pushkin', 'Nikolai Gogol', 'Leo Tolstoy', 'Anton Chekhov',
                     'Ivan Turgenev', 'Ivan Bunin', 'Maxim Gorky'])[1 + n % 7] END,
    1850 + n % 175,
    (ARRAY['Fiction', 'Poetry', 'Literary criticism', 'Course readings'])[1 + n % 4],
    1 + n % 12,
    n % 7 % (2 + n % 12)
FROM generate_series(1, 100000) AS n;

ANALYZE books;
