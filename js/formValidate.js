let txtUser = document.getElementById('user');
txtUser.addEventListener('blur',()=>{
  existsUser(txtUser.value);
},false)
    
let txtEmail = document.getElementById('email');
txtEmail.addEventListener('blur',()=>{
  existsEmail(txtEmail.value);
},false)
    
const existsUser = (user) =>{

  // =====================================================================================
  // proggress
  // =====================================================================================

  let proggress = document.getElementById('form_user');
  proggress.classList.add('proggress');

  let url = "lessons/client_ajax.php";
  let formData = new FormData();
  formData.append("action","existsUser");
  formData.append("user",user);

  fetch(url,{
    method: "POST",
    body: formData
  }).then(res => res.json())
  .then(data =>{
    proggress.classList.remove('proggress');

    let message = document.getElementById('user-message');
    let bar = document.querySelector('.user-title');
    if (data.ok){
      message.innerHTML = "El usuario ya existe";
      bar.classList.add("input-error");
    } else {
      message.innerHTML = "";
      bar.classList.remove("input-error");
    }
  })
}
    
const existsEmail = (email) =>{
  let proggress = document.getElementById('form_email');
  proggress.classList.add('proggress');

  let url = "lessons/client_ajax.php";
  let formData = new FormData();
  formData.append("action","existsEmail");
  formData.append("email",email);

  fetch(url,{
    method: "POST",
    body: formData
  }).then(res => res.json())
  .then(data =>{
    proggress.classList.remove('proggress');

    let message = document.getElementById('email-message');
    let bar = document.querySelector('.email-title');
    if (data.ok){
      message.innerHTML = "Email no disponible";
      bar.classList.add("input-error");
    } else {
      message.innerHTML = "";
      bar.classList.remove("input-error");
    }
  })
}

let container = document.querySelector('.form'); 
let messages = document.querySelector('.errors');
let close = document.querySelector('.errors_close');
close.addEventListener('click',()=> container.removeChild(messages));