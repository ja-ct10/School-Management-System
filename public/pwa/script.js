// public/pwa/script.js

function getData() {
    fetch("/api/data")
        .then((response) => response.json())
        .then((data) => {
            document.getElementById("data").innerText = data.data;
        })
        .catch((error) => console.error("Error:", error));
}
