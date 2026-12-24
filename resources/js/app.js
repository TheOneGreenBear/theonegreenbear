import './BrokenImages';
import './CodeBlocks';
import { initCrosshair, initScramble } from './Hud';
import './Navbar';
import { initParallax } from './Parallax';
import './Passkeys';
import './QuickSearch';
import './SmoothScroll';
import './Tabs';
import './YearCalendar';

document.addEventListener('DOMContentLoaded', () => {
    initParallax('parallax-logo');
    initScramble();
    initCrosshair();
});
