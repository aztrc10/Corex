import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { CustomEase } from 'gsap/CustomEase';

gsap.registerPlugin(ScrollTrigger, CustomEase);
// Phones resize the viewport whenever the browser chrome collapses; pinned sections ignore that.
ScrollTrigger.config({ ignoreMobileResize: true });

export const landingEase = CustomEase.create('corex-enter', '0.16,1,0.3,1');
export { gsap, ScrollTrigger };
