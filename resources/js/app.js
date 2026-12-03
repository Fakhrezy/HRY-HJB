import Alpine from 'alpinejs';
import productDetail from './product';
import shippingPicker from './shipping';
import './catalog';

window.Alpine = Alpine;
Alpine.data('productDetail', productDetail);
Alpine.data('shippingPicker', shippingPicker);

Alpine.start();
