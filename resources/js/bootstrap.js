import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const xsrfCookie = document.querySelector('meta[name="xsrf-cookie"]');
if (xsrfCookie) axios.defaults.xsrfCookieName = xsrfCookie.content;
