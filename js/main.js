"use strict";

// sliders
let i = [1,1,1];
let iMax = [2,2,2];
document.getElementById("btn-nxt-bur").addEventListener('click',()=> btnNxt("slider-bur",0));
document.getElementById("btn-prv-bur").addEventListener('click',()=> btnPrv("slider-bur",0));
// slider-2
document.getElementById("btn-nxt-pzz").addEventListener('click',()=> btnNxt("slider-pzz",1));
document.getElementById("btn-prv-pzz").addEventListener('click',()=> btnPrv("slider-pzz",1));
// slider-3
document.getElementById("btn-nxt-main").addEventListener('click',()=> btnNxt("slider-main",2));
document.getElementById("btn-prv-main").addEventListener('click',()=> btnPrv("slider-main",2));

const btnNxt = (container,num) =>{
    const vw = window.innerWidth;
    const slider = document.getElementById(container);
    slider.scrollLeftMax != slider.scrollLeft
        ? (slider.scroll((vw-200)*i[num],0), i[num]++)
        : (slider.scroll(0,0), iMax[num] = i[num], i[num]=1);
}
const btnPrv = (container,num) =>{
    const vw = window.innerWidth;
    const slider = document.getElementById(container);
    slider.scrollLeft != 0
        ? (slider.scroll(vw*(i[num]-2),0), i[num]--)
        : (slider.scroll(slider.scrollLeftMax,0), i[num]=iMax[num]);
}

const addProduct = (id, token, num=1)=>{
  const url = "lessons/cart.php";
  const formData = new FormData();
  formData.append("id", id);
  formData.append("token", token);
  formData.append("num", num);

  fetch(url,{
    method: "POST",
    body: formData,
    mode: 'cors'
  })
    .then(response => response.json())
    .then(data =>{
      if (data.ok){
        const cart = document.getElementById('cart-counter');
        cart.textContent = data.number;
        
        const message = document.createElement('DIV');
        message.classList.add('message');
        message.innerHTML = `
          <div class="message_content">
            <img src="images/icons/check.png" alt="añadido">
            <h2 class="message_content_info">Su producto fue añadidio al carrito.</h2>
          </div>
          <a class="message_btn" href="checkout.php">ver carrito</a>
        `;
        let messageContainer = document.querySelector('.menu');
        messageContainer.appendChild(message);
        setTimeout(()=>{
          setTimeout(()=>{
            messageContainer.removeChild(message);                
          }, 1100);
        },3000)
      }
    })
}
// details
const vewDetails = (id, token, img, name, price, desc)=>{
    const scrollbar = document.getElementsByTagName('HTML')[0];
    scrollbar.style.overflow = "hidden";
    let amount = 1;

    const container = document.createElement('DIV');
    container.id = 'details-container';
    container.classList.add('modal');
    container.setAttribute('aria-labelledby','label-delete-moda');
    container.setAttribute('aria-hidden','true');
    container.setAttribute('tabindex','-1');
    const content = document.createElement('DIV');
    content.classList.add('details_content');
    content.innerHTML = `
      <img src="${img}" alt="${name}" class="details_content_img">
      <h4 class="details_content_title" id="label-delete-moda">${name} / ${price}$</h4>
      <p class="details_content_text">${desc}</p>
      <div class="details_content_amount">
        <p class="details_content_amount_title">cantidad: </p>
        <div class="details_content_amount_controls">
          <span class="details_content_amount_controls_button subtract">-</span>
          <span class="details_content_amount_value">${amount}</span>
          <span class="details_content_amount_controls_button add">+</span>
        </div>
      </div>
      <div class="details_content_controls">
        <button type="button" class="details_content_btn-add add-product">AGREGAR</button>
        <button type="button" class="details_content_btn-close close">CERRAR</button>
      </div>
    `;
    container.appendChild(content);
    document.body.appendChild(container);
    // events
    const valueAmnt = content.querySelector('.details_content_amount_value');
    const subtractAmnt = content.querySelector('.subtract');
    subtractAmnt.addEventListener('click',()=>{
        if (amount > 1) amount--;
        valueAmnt.textContent = amount;
    })

    const addAmnt = content.querySelector('.add');
    addAmnt.addEventListener('click',()=>{
        amount++;
        valueAmnt.textContent = amount;
    })

    const close = content.querySelector('.close');
    close.addEventListener('click',()=>{
        document.body.removeChild(container);
        scrollbar.style.overflow = "auto";
    })
    container.addEventListener('click',()=>{
        document.body.removeChild(container);
        scrollbar.style.overflow = "auto";
    })
    content.addEventListener('click',e=> e.stopPropagation());

    const image = content.querySelector('.details_content_img');
    image.addEventListener('click',()=>{
        const imgContainer = document.createElement('DIV');
        imgContainer.classList.add('image-container');
        imgContainer.innerHTML = `<span class="close-image">X</span>`;
        const imgX2 = new Image();
        imgX2.src = image.src;
        imgX2.alt = image.alt;
        imgX2.classList.add('image');
        imgContainer.appendChild(imgX2);
        container.appendChild(imgContainer);

        imgContainer.addEventListener('click',e=> e.stopPropagation());
        const closeImg = imgContainer.querySelector('.close-image');
        closeImg.addEventListener('click',()=> container.removeChild(imgContainer));
    })

    const add = content.querySelector('.add-product');
    add.addEventListener('click',()=>{
        addProduct(id, token, amount);
        document.body.removeChild(container);
        scrollbar.style.overflow = "auto";
    })
}