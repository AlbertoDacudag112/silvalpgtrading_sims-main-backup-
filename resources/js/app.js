import './bootstrap';
import './prevent-double-submit';
import Alpine from 'alpinejs';
import { notificationBellComponent } from './notify';
import './notify';

// Register every file in resources/images so Vite::asset() can find it
import.meta.glob(['../images/**']);

window.Alpine = Alpine;
Alpine.data('notificationBell', notificationBellComponent);

Alpine.start();