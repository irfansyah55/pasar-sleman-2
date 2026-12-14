import { drizzle } from 'drizzle-orm/netlify-db';

const connect = () => drizzle();
let client: ReturnType<typeof connect> | undefined;

export const database = () => (client ??= connect());
