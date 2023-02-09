"use strict";

// nav
const nav = document.querySelector('.nav');
window.addEventListener('scroll',()=>{
    if (window.scrollY > 0 && window.innerWidth >= 800) nav.classList.add('nav-full-screen');
    else if (window.scrollY == 0 && window.innerWidth >= 800) nav.classList.remove('nav-full-screen');
})