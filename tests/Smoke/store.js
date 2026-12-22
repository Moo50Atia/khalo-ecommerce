import http from 'k6/http';
import { check, sleep } from 'k6';

const base = __ENV.BASE_URL || 'http://127.0.0.1:18934';
export const options = {
    stages: [10, 50, 100].flatMap(target => [
        { duration: '3s', target },
        { duration: '8s', target },
    ]),
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<500'],
        checks: ['rate==1'],
    },
};
const pages = [['/', 'Browse products'], ['/products', 'Search products'], ['/login', 'name="email"']];
export default function () {
    const [path, text] = pages[(__VU + __ITER) % pages.length];
    const response = http.get(base + path);
    check(response, {
        'HTTP 200': r => r.status === 200,
        'expected page': r => r.body && r.body.includes(text),
    });
    sleep(1);
}
