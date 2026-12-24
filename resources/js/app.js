import './BrokenImages';
import './CodeBlocks';
import { initCrosshair, initScramble } from './Hud';
import './Navbar';
import { initParallax } from './Parallax';
import './SmoothScroll';
import './Tabs';

document.addEventListener('DOMContentLoaded', () => {
    initParallax('parallax-logo');
    initScramble();
    initCrosshair();
});
