export {};

declare global {
    interface Window {
        route: (name: string, params?: Record<string, unknown> | string | number, absolute?: boolean) => string;
    }

    function route(name: string, params?: Record<string, unknown> | string | number, absolute?: boolean): string;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof window.route;
    }
}
