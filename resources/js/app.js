import Alpine from 'alpinejs';
import 'trix';
import 'trix/dist/trix.css';
import * as FilePond from 'filepond';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';
import FilePondPluginImagePreview from 'filepond-plugin-image-preview';
import 'filepond/dist/filepond.min.css';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css';
import financeJournal from './finance-journal';
import createAdminTaskBoard from './admin-task-board';
import { initModernControls } from './modern-controls';

FilePond.registerPlugin(
    FilePondPluginFileValidateSize,
    FilePondPluginFileValidateType,
    FilePondPluginImagePreview
);

window.FilePond = FilePond;
window.Alpine = Alpine;
window.financeJournal = financeJournal;
window.createAdminTaskBoard = createAdminTaskBoard;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initModernControls);
} else {
    initModernControls();
}
