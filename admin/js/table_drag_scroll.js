const containers = document.querySelectorAll(".draggable-table-container");

containers.forEach((container) => {
  let isDown = false;
  let startX;
  let scrollLeft;

  container.addEventListener("mousedown", (e) => {
    isDown = true;
    container.classList.add("active-drag");
    startX = e.pageX - container.offsetLeft;
    scrollLeft = container.scrollLeft;
  });
  container.addEventListener("mouseleave", () => {
    isDown = false;
    container.classList.remove("active-drag");
  });
  container.addEventListener("mouseup", () => {
    isDown = false;
    container.classList.remove("active-drag");
  });
  container.addEventListener("mousemove", (e) => {
    if (!isDown) return;
    e.preventDefault();
    const x = e.pageX - container.offsetLeft;
    const walk = (x - startX) * 2; // Multiplicamos para un scroll más rápido
    container.scrollLeft = scrollLeft - walk;
  });

  const resizeObserver = new ResizeObserver((entries) => {
    for (const entry of entries) {
      if (container.scrollWidth > container.clientWidth) container.classList.add("drag-on");
      else container.classList.remove("drag-on");
    }
  });

  resizeObserver.observe(container);
});
