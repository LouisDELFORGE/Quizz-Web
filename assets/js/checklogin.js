var login = document.getElementById("login");
var register = document.getElementById("register");
var logout = document.getElementById("logout");

fetch('./Scripts/checkloginphp.php',{credentials : 'same-origin'}).then(res => res.json()).then(bool => {
    console.log(bool);
    if (bool != null){
        login.textContent = "";
        register.textContent = "";
        logout.hidden = false;
    }

    fetch('./Scripts/getusername.php',{credentials : 'same-origin'}).then(res => res.json()).then(uname => {
        console.log(uname);
        if (uname != null){
        register.textContent = uname;
    }
})
})

fetch('./Scripts/getrole.php', { credentials: 'same-origin' })
    .then(response => response.json())
    .then(role => {
        var navigation = document.querySelector('header ul');
        if (role !== 'admin' || !navigation || document.getElementById('admin-panel-link')) {
            return;
        }

        var item = document.createElement('li');
        item.id = 'admin-panel-link';
        var link = document.createElement('a');
        link.href = './admin.php';
        link.textContent = 'Administration';
        item.appendChild(link);
        navigation.appendChild(item);
    })
    .catch(() => {});