import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import EmblaCarousel from 'embla-carousel';
import PhotoSwipe from 'photoswipe';
import PhotoSwipeLightbox from 'photoswipe/lightbox';
import { createIcons, Car, ArrowRight } from 'lucide';
window.phaseZeroLibraries = {
 gsap: typeof gsap.to, ScrollTrigger: typeof ScrollTrigger.create,
 Lenis: typeof Lenis, EmblaCarousel: typeof EmblaCarousel,
 PhotoSwipe: typeof PhotoSwipe, PhotoSwipeLightbox: typeof PhotoSwipeLightbox,
 createIcons: typeof createIcons, Car: typeof Car, ArrowRight: typeof ArrowRight,
};
