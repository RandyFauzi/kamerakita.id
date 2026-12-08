

import Alpine from 'alpinejs';
import 'trix';
import 'trix/dist/trix.css';
import financeJournal from './finance-journal';
import createAdminTaskBoard from './admin-task-board';
import { initModernControls } from './modern-controls';

window.Alpine = Alpine;
window.financeJournal = financeJournal;
window.createAdminTaskBoard = createAdminTaskBoard;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initModernControls);
} else {
    initModernControls();
}
