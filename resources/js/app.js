import Alpine from 'alpinejs';
import productDetail from './product';
import shippingPicker from './shipping';
import quickOrder from './quick-order';
import './catalog';

window.Alpine = Alpine;
Alpine.data('productDetail', productDetail);
Alpine.data('shippingPicker', shippingPicker);
Alpine.data('quickOrder', quickOrder);

Alpine.start();
