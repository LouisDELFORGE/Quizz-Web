var login = document.getElementById("login");
var register = document.getElementById("register");

fetch('./Scripts/checkloginphp.php',{credentials : 'same-origin'}).then(res => res.json()).then(bool => {
    console.log(bool);
    if (bool != null){
        login.textContent = "";
        register.textContent = ""
    }

    fetch('./Scripts/getusername.php',{credentials : 'same-origin'}).then(res => res.json()).then(uname => {
        console.log(uname);
        if (uname != null){
        register.textContent = uname;
    }
})
})