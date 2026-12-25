import './BrokenImages';
import './CodeBlocks';
import { initCrosshair, initScramble } from './Hud';
import './Garage';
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
