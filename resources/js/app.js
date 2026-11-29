import { initDisintegrate } from './Disintegrate';
import { initCrosshair, initScramble } from './Hud';
import { initParallax } from './Parallax';
import './SmoothScroll';
import './Tabs';

document.addEventListener('DOMContentLoaded', () => {
    initParallax('parallax-logo');
    initDisintegrate('parallax-logo');
    initScramble();
    initCrosshair();
});
