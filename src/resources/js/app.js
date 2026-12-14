import Alpine from '@alpinejs/csp';

Alpine.data('passwordVisibility', () => ({
    visible: false,

    get fieldType() {
        return this.visible ? 'text' : 'password';
    },

    toggle() {
        this.visible = !this.visible;
    },
}));

Alpine.start();
