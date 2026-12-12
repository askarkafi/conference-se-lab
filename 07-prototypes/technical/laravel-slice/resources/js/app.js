import Alpine from '@alpinejs/csp';

Alpine.data('publication', () => ({
    confirming: false,
    toggle() {
        this.confirming = !this.confirming;
    },
}));

Alpine.start();
