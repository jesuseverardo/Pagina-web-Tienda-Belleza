let productos = [];
let carrito = JSON.parse(localStorage.getItem("carritoTiendaBelleza")) || [];
let catalogoInicializado = false;
let usuarioActual = null;

// Si quieres mandar el pedido directo a tu número, ponlo aquí.
const numeroWhatsApp = "";

document.addEventListener("DOMContentLoaded", () => {
    // Borrar cualquier sesión guardada de versiones anteriores para que SIEMPRE aparezca primero el login.
    localStorage.removeItem("usuarioTiendaBelleza");
    sessionStorage.removeItem("usuarioTiendaBelleza");

    bloquearPagina();

    const formLogin = document.getElementById("formLogin");
    if (formLogin) {
        formLogin.addEventListener("submit", handleLogin);
    }
});

function bloquearPagina() {
    document.body.classList.remove("sesion-activa");
    document.body.classList.add("sin-sesion");
}

function mostrarPagina() {
    document.body.classList.remove("sin-sesion");
    document.body.classList.add("sesion-activa");

    if (!catalogoInicializado) {
        inicializarCatalogo();
    }

    // Quitar #login de la URL si quedó guardado y subir al inicio.
    if (window.location.hash === "#login") {
        history.replaceState(null, "", window.location.pathname);
    }

    window.scrollTo({ top: 0, behavior: "smooth" });
}

function inicializarCatalogo() {
    catalogoInicializado = true;

    obtenerProductos();

    document.getElementById("buscador").addEventListener("input", mostrarProductos);
    document.getElementById("filtroCategoria").addEventListener("change", mostrarProductos);
    document.getElementById("filtroOrden").addEventListener("change", mostrarProductos);
    document.getElementById("soloDisponibles").addEventListener("change", mostrarProductos);
    document.getElementById("limpiarFiltros").addEventListener("click", limpiarFiltros);

    document.getElementById("abrirCarrito").addEventListener("click", abrirCarrito);
    document.getElementById("cerrarCarrito").addEventListener("click", cerrarCarrito);
    document.getElementById("overlayCarrito").addEventListener("click", cerrarCarrito);
    document.getElementById("seguirComprando").addEventListener("click", cerrarCarrito);
    document.getElementById("finalizarPedido").addEventListener("click", finalizarPedido);
    document.getElementById("vaciarCarrito").addEventListener("click", vaciarCarrito);

    mostrarCarrito();
}

function handleLogin(evento) {
    evento.preventDefault();

    const formulario = evento.target;
    const boton = formulario.querySelector("button[type='submit']");
    const mensajeLogin = document.getElementById("mensajeLogin");
    const formData = new FormData(formulario);

    mensajeLogin.textContent = "Validando datos...";
    mensajeLogin.className = "mensaje-login";
    boton.disabled = true;

    fetch("login.php?nocache=" + Date.now(), {
        method: "POST",
        body: formData,
        cache: "no-store"
    })
    .then(respuesta => respuesta.text())
    .then(texto => {
        let datos;

        try {
            datos = JSON.parse(texto);
        } catch (error) {
            console.error("Respuesta recibida de login.php:", texto);
            throw new Error("login.php no devolvió JSON válido.");
        }

        if (datos.error) {
            mensajeLogin.textContent = datos.error;
            mensajeLogin.classList.add("error");
            boton.disabled = false;
            return;
        }

        mensajeLogin.textContent = datos.mensaje || "Inicio de sesión exitoso.";
        mensajeLogin.classList.add("ok");

        usuarioActual = {
            id_usuario: datos.id_usuario,
            nombre: datos.nombre || formData.get("nombre")
        };

        sessionStorage.setItem("usuarioTiendaBelleza", JSON.stringify(usuarioActual));

        mostrarPagina();
    })
    .catch(error => {
        console.error("Error al iniciar sesión:", error);
        mensajeLogin.textContent = "No se pudo iniciar sesión. Revisa la respuesta de login.php en la consola.";
        mensajeLogin.classList.add("error");
        boton.disabled = false;
    });
}

function obtenerProductos() {
    fetch("productos.php?nocache=" + Date.now())
        .then(respuesta => respuesta.json())
        .then(datos => {
            if (!Array.isArray(datos)) {
                document.getElementById("catalogo").innerHTML = `
                    <p class="error">No se pudieron cargar los productos.</p>
                `;
                return;
            }

            productos = datos;
            cargarCategorias();
            mostrarProductos();
        })
        .catch(error => {
            console.error("Error al cargar productos:", error);
            document.getElementById("catalogo").innerHTML = `
                <p class="error">No se pudieron cargar los productos.</p>
            `;
        });
}

function cargarCategorias() {
    const filtroCategoria = document.getElementById("filtroCategoria");
    filtroCategoria.innerHTML = `<option value="todos">Todas las categorías</option>`;

    const categorias = [...new Set(productos.map(producto => producto.categoria))];

    categorias.forEach(categoria => {
        const opcion = document.createElement("option");
        opcion.value = categoria;
        opcion.textContent = categoria;
        filtroCategoria.appendChild(opcion);
    });
}

function mostrarProductos() {
    const catalogo = document.getElementById("catalogo");
    const textoBusqueda = document.getElementById("buscador").value.toLowerCase();
    const categoriaSeleccionada = document.getElementById("filtroCategoria").value;
    const ordenSeleccionado = document.getElementById("filtroOrden").value;
    const soloDisponibles = document.getElementById("soloDisponibles").checked;

    catalogo.innerHTML = "";

    let productosFiltrados = productos.filter(producto => {
        const descripcion = String(producto.descripcion || "").toLowerCase();
        const descripcionLarga = String(producto.descripcion_larga || "").toLowerCase();
        const categoria = String(producto.categoria || "");
        const stock = parseInt(producto.stock || 0);

        const coincideNombre = descripcion.includes(textoBusqueda) || descripcionLarga.includes(textoBusqueda);
        const coincideCategoria = categoriaSeleccionada === "todos" || categoria === categoriaSeleccionada;
        const coincideDisponibilidad = !soloDisponibles || stock > 0;

        return coincideNombre && coincideCategoria && coincideDisponibilidad;
    });

    if (ordenSeleccionado === "precio_asc") {
        productosFiltrados.sort((a, b) => parseFloat(a.precio) - parseFloat(b.precio));
    }

    if (ordenSeleccionado === "precio_desc") {
        productosFiltrados.sort((a, b) => parseFloat(b.precio) - parseFloat(a.precio));
    }

    if (productosFiltrados.length === 0) {
        catalogo.innerHTML = `<p class="sin-resultados">No se encontraron productos.</p>`;
        return;
    }

    const productosPorCategoria = {};

    productosFiltrados.forEach(producto => {
        if (!productosPorCategoria[producto.categoria]) {
            productosPorCategoria[producto.categoria] = [];
        }

        productosPorCategoria[producto.categoria].push(producto);
    });

    for (const categoria in productosPorCategoria) {
        const seccion = document.createElement("section");
        seccion.classList.add("seccion-categoria");

        seccion.innerHTML = `
            <h2 class="titulo-categoria">${escaparHTML(categoria)}</h2>
            <div class="productos-grid"></div>
        `;

        const grid = seccion.querySelector(".productos-grid");

        productosPorCategoria[categoria].forEach(producto => {
            const tarjeta = document.createElement("div");
            tarjeta.classList.add("producto");

            const stock = parseInt(producto.stock || 0);

            if (stock <= 0) {
                tarjeta.classList.add("producto-agotado");
            }

            const rutaImagen = resolverRutaImagen(producto.imagen);
            const descripcion = escaparHTML(producto.descripcion || "Producto");
            const descripcionLargaOriginal = String(producto.descripcion_larga || "").trim();
            const descripcionLarga = descripcionLargaOriginal
                ? escaparHTML(descripcionLargaOriginal)
                : "Sin descripción larga registrada.";
            const categoriaProducto = escaparHTML(producto.categoria || "");
            const precio = parseFloat(producto.precio || 0).toFixed(2);

            tarjeta.innerHTML = `
                ${stock <= 0 ? `<span class="etiqueta-agotado">Agotado</span>` : ""}

                ${
                    rutaImagen
                    ? `<img class="imagen-producto" src="${rutaImagen}" alt="${descripcion}">`
                    : `<div class="imagen-producto imagen-vacia">Sin imagen</div>`
                }

                <h3>${descripcion}</h3>
                <p class="descripcion-larga">${descripcionLarga}</p>
                <p class="categoria">Categoría: ${categoriaProducto}</p>
                <p class="precio">$${precio}</p>
                <p class="stock">Stock: ${stock}</p>

                <p class="${stock > 0 ? "disponible" : "agotado"}">
                    ${stock > 0 ? "Disponible" : "No disponible"}
                </p>

                <button class="btn-carrito" ${stock <= 0 ? "disabled" : ""}>
                    ${stock > 0 ? "Agregar al carrito" : "Producto agotado"}
                </button>
            `;

            const boton = tarjeta.querySelector(".btn-carrito");

            if (stock > 0) {
                boton.addEventListener("click", () => agregarAlCarrito(producto.id_producto));
            }

            const imagen = tarjeta.querySelector("img");
            if (imagen) {
                imagen.onerror = () => {
                    imagen.outerHTML = `<div class="imagen-producto imagen-vacia">Imagen no encontrada</div>`;
                };
            }

            grid.appendChild(tarjeta);
        });

        catalogo.appendChild(seccion);
    }
}

function limpiarFiltros() {
    document.getElementById("buscador").value = "";
    document.getElementById("filtroCategoria").value = "todos";
    document.getElementById("filtroOrden").value = "normal";
    document.getElementById("soloDisponibles").checked = false;

    mostrarProductos();
}

function agregarAlCarrito(idProducto) {
    const producto = productos.find(p => String(p.id_producto) === String(idProducto));

    if (!producto) {
        return;
    }

    const stockDisponible = parseInt(producto.stock || 0);
    const itemExistente = carrito.find(item => String(item.id_producto) === String(idProducto));
    const cantidadActual = itemExistente ? itemExistente.cantidad : 0;

    if (cantidadActual >= stockDisponible) {
        alert("No hay suficiente stock disponible.");
        return;
    }

    if (itemExistente) {
        itemExistente.cantidad++;
    } else {
        carrito.push({
            id_producto: producto.id_producto,
            descripcion: producto.descripcion,
            precio: parseFloat(producto.precio),
            imagen: producto.imagen,
            stock: stockDisponible,
            cantidad: 1
        });
    }

    guardarCarrito();
    mostrarCarrito();
    abrirCarrito();
}

function mostrarCarrito() {
    const listaCarrito = document.getElementById("listaCarrito");
    const totalCarrito = document.getElementById("totalCarrito");
    const contadorFlotante = document.getElementById("contadorFlotante");

    listaCarrito.innerHTML = "";

    if (carrito.length === 0) {
        listaCarrito.innerHTML = `<p class="carrito-vacio">El carrito está vacío.</p>`;
        totalCarrito.textContent = "$0.00";
        contadorFlotante.textContent = "0";
        return;
    }

    let total = 0;
    let cantidadTotal = 0;

    carrito.forEach(item => {
        const subtotal = item.precio * item.cantidad;
        total += subtotal;
        cantidadTotal += item.cantidad;

        const div = document.createElement("div");
        div.classList.add("item-carrito");

        div.innerHTML = `
            <img src="${resolverRutaImagen(item.imagen)}" alt="${escaparHTML(item.descripcion)}">

            <div class="info-carrito">
                <h4>${escaparHTML(item.descripcion)}</h4>
                <p>$${item.precio.toFixed(2)} c/u</p>

                <div class="controles-carrito">
                    <button onclick="cambiarCantidad(${item.id_producto}, -1)">-</button>
                    <span>${item.cantidad}</span>
                    <button onclick="cambiarCantidad(${item.id_producto}, 1)">+</button>
                </div>

                <p class="subtotal">Subtotal: $${subtotal.toFixed(2)}</p>
                <button class="btn-eliminar" onclick="eliminarDelCarrito(${item.id_producto})">Eliminar</button>
            </div>
        `;

        listaCarrito.appendChild(div);
    });

    totalCarrito.textContent = "$" + total.toFixed(2);
    contadorFlotante.textContent = cantidadTotal;
}

function cambiarCantidad(idProducto, cambio) {
    const item = carrito.find(producto => String(producto.id_producto) === String(idProducto));

    if (!item) {
        return;
    }

    const nuevaCantidad = item.cantidad + cambio;

    if (nuevaCantidad <= 0) {
        eliminarDelCarrito(idProducto);
        return;
    }

    if (nuevaCantidad > item.stock) {
        alert("No hay más stock disponible.");
        return;
    }

    item.cantidad = nuevaCantidad;
    guardarCarrito();
    mostrarCarrito();
}

function eliminarDelCarrito(idProducto) {
    carrito = carrito.filter(item => String(item.id_producto) !== String(idProducto));
    guardarCarrito();
    mostrarCarrito();
}

function vaciarCarrito() {
    carrito = [];
    guardarCarrito();
    mostrarCarrito();
}

function obtenerUsuarioPedido() {
    if (usuarioActual) {
        return usuarioActual;
    }

    try {
        const guardado = sessionStorage.getItem("usuarioTiendaBelleza");
        if (guardado) {
            usuarioActual = JSON.parse(guardado);
            return usuarioActual;
        }
    } catch (e) {
        return null;
    }

    return null;
}

function finalizarPedido() {
    if (carrito.length === 0) {
        alert("El carrito está vacío.");
        return;
    }

    const usuario = obtenerUsuarioPedido();

    if (!usuario) {
        alert("Debes iniciar sesión antes de finalizar el pedido.");
        return;
    }

    const confirmar = confirm(
        "Tu pedido se registrará con estas condiciones:\n\n" +
        "Pago: contra entrega\n" +
        "Entrega: recoger en sucursal\n" +
        "Sucursal: Coyotepec, Centro\n\n" +
        "¿Deseas continuar?"
    );

    if (!confirmar) {
        return;
    }

    const botonFinalizar = document.getElementById("finalizarPedido");
    botonFinalizar.disabled = true;
    botonFinalizar.textContent = "Registrando pedido...";

    const pedido = {
        carrito: carrito.map(item => ({
            id_producto: item.id_producto,
            cantidad: item.cantidad
        }))
    };

    fetch("guardar_pedido.php?nocache=" + Date.now(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(pedido)
    })
        .then(respuesta => respuesta.json())
        .then(datos => {
            botonFinalizar.disabled = false;
            botonFinalizar.textContent = "Finalizar pedido";

            if (datos.error) {
                alert(datos.error);
                return;
            }

            const mensajeWhatsApp = construirMensajeWhatsApp(datos);
            const enlace = numeroWhatsApp.trim() !== ""
                ? `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(mensajeWhatsApp)}`
                : `https://wa.me/?text=${encodeURIComponent(mensajeWhatsApp)}`;

            alert(
                "Pedido registrado correctamente.\n\n" +
                "Número de pedido: " + datos.numero_pedido + "\n" +
                "ID de pedido: " + datos.id_pedido + "\n" +
                "Pago: " + datos.metodo_pago + "\n" +
                "Entrega: " + datos.tipo_entrega + "\n" +
                "Sucursal: " + datos.sucursal + "\n" +
                "Total: $" + parseFloat(datos.total).toFixed(2) + "\n\n" +
                (datos.correo_enviado ? "Se envió confirmación al correo." : "El pedido quedó guardado, pero no se pudo confirmar el envío del correo.")
            );

            carrito = [];
            guardarCarrito();
            mostrarCarrito();
            cerrarCarrito();
            obtenerProductos();

            window.open(enlace, "_blank");
        })
        .catch(error => {
            console.error("Error al registrar pedido:", error);
            botonFinalizar.disabled = false;
            botonFinalizar.textContent = "Finalizar pedido";
            alert("No se pudo registrar el pedido. Revisa que guardar_pedido.php esté subido al hosting.");
        });
}

function construirMensajeWhatsApp(datos) {
    let mensaje = "Hola, quiero confirmar mi pedido de Tienda de Belleza.\n\n";
    mensaje += "Número de pedido: " + datos.numero_pedido + "\n";
    mensaje += "ID de pedido: " + datos.id_pedido + "\n";
    mensaje += "Correo: " + datos.correo_cliente + "\n";
    mensaje += "Pago: " + datos.metodo_pago + "\n";
    mensaje += "Entrega: " + datos.tipo_entrega + "\n";
    mensaje += "Sucursal: " + datos.sucursal + "\n";
    mensaje += "Estado: " + datos.estado + "\n\n";
    mensaje += "Productos:\n";

    if (Array.isArray(datos.detalle)) {
        datos.detalle.forEach(item => {
            mensaje += "- " + item.producto + " x" + item.cantidad + " = $" + parseFloat(item.subtotal).toFixed(2) + "\n";
        });
    }

    mensaje += "\nTotal: $" + parseFloat(datos.total).toFixed(2) + "\n\n";
    mensaje += "Gracias.";

    return mensaje;
}

function guardarCarrito() {
    localStorage.setItem("carritoTiendaBelleza", JSON.stringify(carrito));
}

function abrirCarrito() {
    document.getElementById("panelCarrito").classList.add("abierto");
    document.getElementById("overlayCarrito").classList.add("activo");
}

function cerrarCarrito() {
    document.getElementById("panelCarrito").classList.remove("abierto");
    document.getElementById("overlayCarrito").classList.remove("activo");
}

function escaparHTML(texto) {
    return String(texto)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function resolverRutaImagen(rutaOriginal) {
    let ruta = rutaOriginal ? String(rutaOriginal).trim() : "";

    if (!ruta) {
        return "";
    }

    if (/^https?:\/\//i.test(ruta)) {
        return ruta;
    }

    if (!ruta.startsWith("Imagenes/")) {
        ruta = "Imagenes/" + ruta;
    }

    return encodeURI(ruta);
}
