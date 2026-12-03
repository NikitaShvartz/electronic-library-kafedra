import http from 'k6/http';
import { check } from 'k6';

export const options = {
    scenarios: {
        catalog_search: {
            executor: 'constant-arrival-rate',
            rate: 50,
            timeUnit: '1s',
            duration: __ENV.DURATION || '20s',
            preAllocatedVUs: 20,
            maxVUs: 100,
        },
    },
    summaryTrendStats: ['avg', 'p(50)', 'p(95)', 'p(99)'],
    thresholds: {
        http_req_duration: ['p(95)<=300'],
        http_req_failed: ['rate<0.01'],
        checks: ['rate>0.99'],
        dropped_iterations: ['count == 0'],
    },
};

export default function () {
    const baseUrl = __ENV.BASE_URL || 'http://localhost:8080';
    const response = http.get(`${baseUrl}/books?q=Dostoevsky`);

    check(response, {
        'catalog search responds with 200': (result) => result.status === 200,
        'catalog search returns 100 matching books': (result) => {
            if (result.status !== 200) return false;
            const books = result.json();
            return Array.isArray(books) && books.length === 100
                && books.every((book) => book.author === 'Fyodor Dostoevsky');
        },
    });
}
