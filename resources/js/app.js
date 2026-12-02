import Alpine from 'alpinejs';
import productDetail from './product';
import './catalog';

window.Alpine = Alpine;
Alpine.data('productDetail', productDetail);

Alpine.start();
