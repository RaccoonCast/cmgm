
 function copyToClipboard(text) {
    var previousFocus = document.activeElement;
    var dummy = document.createElement("textarea");
    // to avoid breaking orgain page when copying more words
    // cant copy when adding below this code
    // dummy.style.display = 'none'
    document.body.appendChild(dummy);
    //Be careful if you use texarea. setAttribute('value', value), which works with "input" does not work with "textarea". – Eduard
    dummy.value = text;
    dummy.select();
    document.execCommand("copy");
    document.body.removeChild(dummy);
    if (previousFocus && typeof previousFocus.focus === "function") {
        previousFocus.focus({ preventScroll: true });
    }
}
// PRETTY INFO DISPLAY
function getQueryVariable(variable)
{
       var query = window.location.search.substring(1);
       var vars = query.split("&");
       for (var i=0;i<vars.length;i++) {
               var pair = vars[i].split("=");
               if(pair[0] == variable){return pair[1];}
       }
       return(false);
}

function myFunction2() {
var lat = getQueryVariable("latitude");
var long = getQueryVariable("longitude");
var latlong = lat + "," + long
console.log(lat);
console.log(long);
console.log(latlong);
copyToClipboard(latlong);
 }
