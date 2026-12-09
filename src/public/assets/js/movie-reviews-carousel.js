(() => {
  "use strict";

  const carousel = document.querySelector("[data-review-carousel]");
  if (!carousel) return;

  const viewport = carousel.querySelector(".movie-review-carousel__viewport");
  const previous = carousel.querySelector("[data-review-previous]");
  const next = carousel.querySelector("[data-review-next]");
  if (!viewport || !previous || !next) return;

  const updateControls = () => {
    const maximumScroll = viewport.scrollWidth - viewport.clientWidth;
    previous.disabled = viewport.scrollLeft <= 2;
    next.disabled = viewport.scrollLeft >= maximumScroll - 2;
    const hasOverflow = maximumScroll > 2;
    previous.hidden = !hasOverflow;
    next.hidden = !hasOverflow;
  };

  const move = (direction) => {
    const firstCard = viewport.querySelector(".review-card");
    if (!firstCard) return;
    const gap = Number.parseFloat(getComputedStyle(viewport.querySelector(".movie-review-carousel__track")).columnGap) || 0;
    const distance = firstCard.getBoundingClientRect().width + gap;
    viewport.scrollBy({ left: direction * distance, behavior: "smooth" });
  };

  previous.addEventListener("click", () => move(-1));
  next.addEventListener("click", () => move(1));
  viewport.addEventListener("scroll", updateControls, { passive: true });
  window.addEventListener("resize", updateControls);
  updateControls();
})();
