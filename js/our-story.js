/* ═══════════════════════════════════════════════════════
   LAYERED — our-story.js
   Page-specific scroll effects for the Our Story page.
═══════════════════════════════════════════════════════ */

/* Same 3D press feel as the nav/qty buttons -- these hero CTAs never
   had it wired up (attachPress lives in nav.js, loaded above this). */
document.querySelectorAll('.story-hero__btn').forEach(btn => {
  const face = btn.querySelector('.product-tabs__btn-face');
  gsap.set(face, { y: -5 });
  attachPress(btn, face, -5);
});

gsap.to('.story-values__curved-text', {
  rotation: 360,
  ease: 'none',
  scrollTrigger: {
    trigger: '.story-values',
    start: 'top bottom',
    end: 'bottom top',
    scrub: true,
  },
});

/* Hearts materialize bottom-to-top like rising vapor: each fades in
   from 0 up to its own baked-in opacity (faint at top, solid at
   bottom). stagger "from: end" starts the bottom-most (last in DOM)
   heart first. */
const storyHearts = gsap.utils.toArray('.story-values__heart');
const storyHeartOpacities = storyHearts.map(h => parseFloat(h.getAttribute('opacity')) || 1);

gsap.fromTo(storyHearts,
  { opacity: 0 },
  {
    opacity: (i) => storyHeartOpacities[i],
    ease: 'none',
    stagger: { each: 0.06, from: 'end' },
    scrollTrigger: {
      trigger: '.story-values',
      start: 'top bottom',
      end: 'bottom top',
      scrub: true,
    },
  }
);
