import './BrokenImages';
import './CodeBlocks';
import './Discoveries';
import { initCrosshair, initScramble } from './Hud';
import './Garage';
import './Navbar';
import './NightSwitch';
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
