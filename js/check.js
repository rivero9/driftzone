"user strict";

const updateAmount = (amount, id, action) =>{
  if (parseInt(amount) > 0){
    let progressContainer = document.querySelector('.shopping-cart');
    progressContainer.style.cursor = "progress";
    let progressCourtine = document.getElementById('courtine');
    progressCourtine.style = "block";

    if (action == "add") amount = parseInt(amount)+1;
    else if (action == "substract") amount = parseInt(amount)-1;
    const url = "lessons/update_amount.php";
    const formData = new FormData();
    formData.append("action", "update");
    formData.append("amount", amount);
    formData.append("id", id);

    fetch(url,{
      method: "POST",
      body: formData,
      mode: 'cors'
    })
      .then(response => response.json())
      .then(data =>{
        if (data.ok){
          const subtotal = document.getElementById('subtotal_' + id);
          subtotal.textContent = data.sub;
          const amountValue = document.getElementById('amount_' + id);
          amountValue.textContent = amount;
          const newAmount = document.getElementById('input-amount_' + id);
          newAmount.value = amount;
  
          let total = 0.00;
          const list = document.getElementsByName('subtotal[]');
          for (let i = 0; i < list.length; i++){
            total += parseFloat(list[i].innerHTML.replace(/[$]/g, ''));
          }
          total = new Intl.NumberFormat('en-US',{
            minimumFractionDigits: 2
          }).format(total);
          document.getElementById('total').textContent = total + "$";

          
          progressContainer.style.cursor = "auto";
          progressCourtine.style = "none";
        }
      })}
}

let deleteProduct = document.getElementById('delete');
deleteProduct.addEventListener('click',()=>{
  let id = document.getElementById('delete').value;

  const url = "lessons/update_amount.php";
  const formData = new FormData();
  formData.append("action", "delete");
  formData.append("id", id);

  fetch(url,{
    method: "POST",
    body: formData,
    mode: 'cors'
  })
    .then(response => response.json())
    .then(data =>{
      if (data.ok) location.reload();
    })
})

// modal
const modal = document.getElementById('delete-modal');
const modalContent = document.querySelector('.modal_content');
const openModal = document.querySelectorAll('.delete');
openModal.forEach(btn =>{
  btn.addEventListener('click',()=>{
    modal.style.display = "flex";
    modal.style.animation = "modal .2s ease forwards";
    modalContent.style.animation = "modal-content .5s .1s ease-in forwards";

    let id = btn.dataset.bsId;
    let btnDelete = modal.querySelector('.modal_content_footer #delete');
    btnDelete.value = id;
  })
})

const closeModal = document.getElementById('close');
closeModal.addEventListener('click',()=>{
  modal.style.animation = "modal .5s ease reverse backwards";
  modal.style.display = "none";
})