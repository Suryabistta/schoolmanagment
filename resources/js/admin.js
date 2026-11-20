import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import 'trix';

// File attachments in the rich-text editor are disabled; images are managed via upload fields.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
