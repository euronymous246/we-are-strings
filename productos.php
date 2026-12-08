<?php
$host = 'localhost';
$dbname = 'we_are_strings';
$username = 'root';
$password = '';
$productos = [];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query("SELECT id, nombre, precio, categoria, tipo, descripcion AS desc_prod, stock FROM productos");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $productos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>We are strings</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0;font-family:Arial,sans-serif}
  body{background:#f4f4f9;color:#333}
  
  header{background:#fff;padding:15px 30px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #ddd;position:sticky;top:0;z-index:10}
  .logo{font-weight:bold;font-size:18px;color:#5c469c;text-decoration:none;display:flex;align-items:center;gap:8px}
  .logo img{width:24px}
  .busqueda input{padding:6px 12px;border:1px solid #ccc;border-radius:4px;width:250px}
  
  .contenedor{display:flex;padding:20px;gap:20px}
  aside{width:220px;background:#fff;padding:15px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.05);height:fit-content}
  aside h3{font-size:14px;margin-bottom:10px;color:#5c469c}
  .grupo{margin-bottom:15px}
  .grupo label{display:block;font-size:12px;margin-bottom:5px;color:#666}
  .grupo input[type="text"],.grupo select,.grupo input[type="number"]{width:100%;padding:6px;border:1px solid #ccc;border-radius:4px;font-size:12px}
  .btn{background:#5c469c;color:#fff;border:none;padding:8px;border-radius:4px;cursor:pointer;width:100%;font-weight:bold;font-size:12px}
  
  main{flex:1}
  .barra-superior{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
  .pestanas button{padding:6px 14px;border:none;background:#ddd;cursor:pointer;border-radius:4px;font-weight:bold;font-size:12px}
  .pestanas button.activo{background:#5c469c;color:#fff}
  
  .rejilla{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}
  .tarjeta{background:#fff;border-radius:8px;padding:10px;box-shadow:0 2px 5px rgba(0,0,0,0.05);display:flex;flex-direction:column}
  .tarjeta-img{width:100%;height:130px;background:#fff;border:1px solid #eee;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:28px;overflow:hidden;cursor:pointer;padding:8px}
  .tarjeta-img img{width:100%;height:100%;object-fit:contain}
  .tarjeta h4{font-size:13px;margin:8px 0 4px}
  .tarjeta p{font-size:11px;color:#777;margin-bottom:6px;flex:1}
  .stock-info{font-size:10px;color:#888;margin-bottom:4px}
  .precio{font-size:13px;font-weight:bold;color:#333;margin-bottom:8px}
  .acciones{display:flex;gap:6px}
  .acciones button{flex:1;padding:6px;border:none;border-radius:4px;font-size:11px;cursor:pointer}
  .btn-ver{background:#eee;color:#333}
  .btn-comprar{background:#5c469c;color:#fff;font-weight:bold}
  

  .modal-fondo{position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:50}
  .modal-fondo.activo{display:flex}
  .modal{background:#fff;padding:20px;border-radius:8px;width:450px;max-height:90vh;overflow-y:auto;position:relative}
  .cerrar{position:absolute;top:10px;right:15px;background:none;border:none;font-size:16px;cursor:pointer}
  
  .modal-img { width: 100%; height: 200px; background: #fff; border:1px solid #eee; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 50px; overflow: hidden; margin-bottom: 15px; padding:10px; }
  .modal-img img { width: 100%; height: 100%; object-fit: contain; }
  .modal h3 { font-size: 16px; margin-bottom: 8px; color: #333; }
  .modal-desc { font-size: 13px; color: #666; margin-bottom: 12px; line-height: 1.4; }
  .modal-precio { font-size: 16px; font-weight: bold; color: #5c469c; margin-bottom: 15px; }

  .carrito-panel{position:fixed;top:0;right:0;width:350px;height:100%;background:#fff;box-shadow:-2px 0 5px rgba(0,0,0,0.1);z-index:60;transform:translateX(100%);transition:0.3s;display:flex;flex-direction:column}
  .carrito-panel.activo{transform:translateX(0)}
  .carrito-header{padding:15px;border-bottom:1px solid #ddd;display:flex;justify-content:space-between;font-weight:bold}
  .carrito-body{flex:1;overflow-y:auto;padding:15px}
  .carrito-footer{padding:15px;border-top:1px solid #ddd;background:#fafafa}
  
  .item-carrito{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-size:12px;border-bottom:1px solid #eee;padding-bottom:8px}
  .btn-eliminar{background:#ff4d4d;color:#fff;border:none;padding:4px 8px;border-radius:4px;cursor:pointer;font-size:10px;margin-left:8px}

  .campo{margin-bottom:10px}
  .campo label{display:block;font-size:11px;font-weight:bold;margin-bottom:3px}
  .campo input,.campo select{width:100%;padding:6px;border:1px solid #ccc;border-radius:4px;font-size:12px}
  .pasos{display:flex;margin-bottom:15px;font-size:12px;font-weight:bold;color:#888;justify-content:space-between}
  .paso.activo{color:#5c469c}
</style>
</head>
<body>

<header>
  <a href="index.php" class="logo"><img src="guitarraicon.png" alt="Logo de We are Strings"> We are Strings</a>
  <div class="busqueda"><input type="text" id="buscador" placeholder="Buscar..."></div>
  <div>
    <button onclick="abrirCarrito()" style="background:none;border:none;cursor:pointer;font-size:16px">🛒 (<span id="contador">0</span>)</button>
  </div>
</header>

<div class="contenedor">
  <aside>
    <h3>Filtros</h3>
    <div class="grupo">
      <label>Categoría</label>
      <label><input type="checkbox" class="filtro-cat" value="Instrumentos" checked> Instrumentos</label>
      <label><input type="checkbox" class="filtro-cat" value="Accesorios" checked> Accesorios</label>
      <label><input type="checkbox" class="filtro-cat" value="Servicios" checked> Servicios</label>
    </div>
    <div class="grupo">
      <label>Tipo</label>
      <select id="filtroTipo">
        <option value="Todos">Todos</option>
        <option value="Guitarra">Guitarra</option>
        <option value="Bajo">Bajo</option>
        <option value="Violín">Violín</option>
        <option value="Accesorio">Accesorio</option>
        <option value="Servicio">Servicio</option>
      </select>
    </div>
    <div class="grupo">
      <label>Precio Máximo</label>
      <input type="number" id="filtroPrecio" placeholder="Ej. 5000">
    </div>
    <button class="btn" onclick="renderizar()">Filtrar</button>
  </aside>

  <main>
    <div class="barra-superior">
      <div class="pestanas">
        <button id="btnProd" class="activo" onclick="cambiarPestana('Productos')">Productos</button>
        <button id="btnServ" onclick="cambiarPestana('Servicios')">Servicios</button>
      </div>
      <select id="orden" onchange="renderizar()" style="padding:5px;border-radius:4px">
        <option value="recientes">Más recientes</option>
        <option value="menor">Menor precio</option>
        <option value="mayor">Mayor precio</option>
      </select>
    </div>
    <div class="rejilla" id="rejilla"></div>
  </main>
</div>


<div class="modal-fondo" id="modalDetalle">
  <div class="modal">
    <button class="cerrar" onclick="cerrarDetalle()">✕</button>
    <div id="detalleContenido"></div>
  </div>
</div>

<div class="carrito-panel" id="panelCarrito">
  <div class="carrito-header"><span>Mi Carrito</span><button onclick="cerrarCarrito()" style="border:none;background:none;cursor:pointer">✕</button></div>
  <div class="carrito-body" id="carritoBody"></div>
  <div class="carrito-footer">
    <div style="font-size:13px;margin-bottom:12px"><b>Total: <span id="carritoTotal">$0 MXN</span></b></div>
    <button class="btn" onclick="abrirPago()">Ir a pagar</button>
  </div>
</div>


<div class="modal-fondo" id="modalPago">
  <div class="modal">
    <button class="cerrar" onclick="cerrarPago()">✕</button>
    <div class="pasos"><span id="p1" class="paso activo">1. Datos</span><span id="p2" class="paso">2. Pago</span><span id="p3" class="paso">3. Listo</span></div>
    
    <div id="vistaPaso1">
      <div class="campo"><label>Teléfono</label><input type="text" id="pTel"></div>
      <button class="btn" onclick="irPaso2()">Continuar</button>
    </div>
    
    <div id="vistaPaso2" style="display:none">
      <div class="campo"><label>Número de Tarjeta</label><input type="text" id="pTar" placeholder="4242 4242..."></div>
      <button class="btn" onclick="finalizarPago()">Pagar</button>
    </div>
    
    <div id="vistaPaso3" style="display:none;text-align:center">
      <h3>¡Pago Exitoso! 🎉</h3>
      <p style="font-size:12px;margin:10px 0">Tu pedido ha sido procesado correctamente y se actualizó el stock.</p>
      <button class="btn" onclick="location.reload()">Cerrar y recargar</button>
    </div>
  </div>
</div>

<script>
const PRODUCTOS = <?php echo json_encode($productos); ?>;

let pestana = "Productos";
let carrito = [];

try {
  carrito = JSON.parse(localStorage.getItem('carritoCompra') || '[]');
} catch (error) {
  carrito = [];
}

function obtenerImg(id){
  return `<img src="img/${id}.jpg" alt="Imagen del producto" onerror="this.onerror=null;this.src='guitarraicon.png';">`;
}

function renderizar(){
  let texto = document.getElementById("buscador").value.toLowerCase();
  let cats = [...document.querySelectorAll(".filtro-cat:checked")].map(e => e.value);
  let tipo = document.getElementById("filtroTipo").value;
  let precioMax = parseFloat(document.getElementById("filtroPrecio").value) || Infinity;
  let orden = document.getElementById("orden").value;

  let lista = PRODUCTOS.filter(p => {
    let esServicio = p.categoria === "Servicios";
    let matchPestana = (pestana === "Productos" && !esServicio) || (pestana === "Servicios" && esServicio);
    return matchPestana && cats.includes(p.categoria) && (tipo === "Todos" || p.tipo === tipo) && p.precio <= precioMax && p.nombre.toLowerCase().includes(texto);
  });

  if(orden === "menor") lista.sort((a,b)=>a.precio-b.precio);
  if(orden === "mayor") lista.sort((a,b)=>b.precio-a.precio);

  document.getElementById("rejilla").innerHTML = lista.map(p => `
    <div class="tarjeta">
      <div class="tarjeta-img" onclick="verDetalle('${p.id}')">${obtenerImg(p.id)}</div>
      <h4>${p.nombre}</h4>
      <p>${p.desc_prod}</p>
      <div class="stock-info">Stock disponible: <b>${p.stock}</b></div>
      <div class="precio">$${p.precio} MXN</div>
      <div class="acciones">
        <button class="btn-ver" onclick="verDetalle('${p.id}')">Ver</button>
        <button class="btn-comprar" onclick="agregar('${p.id}')" ${p.stock <= 0 ? 'disabled style="background:#ccc;cursor:not-allowed"' : ''}>+ Carrito</button>
      </div>
    </div>
  `).join("");
}

function cambiarPestana(p){
  pestana = p;
  document.getElementById("btnProd").className = p === "Productos" ? "activo" : "";
  document.getElementById("btnServ").className = p === "Servicios" ? "activo" : "";
  renderizar();
}

function agregar(id){
  let producto = PRODUCTOS.find(p => p.id === id);
  let item = carrito.find(i => i.id === id);
  let cantidadActual = item ? item.qty : 0;

  if (cantidadActual + 1 > producto.stock) {
    alert("No hay suficiente stock disponible para agregar más unidades.");
    return;
  }

  if(item) item.qty++;
  else carrito.push({id, qty:1});
  actualizarCarrito();
}
function eliminarDelCarrito(id){
  carrito = carrito.filter(i => i.id !== id);
  actualizarCarrito();
}

function actualizarCarrito(){
  localStorage.setItem('carritoCompra', JSON.stringify(carrito));
  document.getElementById("contador").textContent = carrito.reduce((a,c)=>a+c.qty,0);
  let total = carrito.reduce((sum, i) => {
    let p = PRODUCTOS.find(x => x.id === i.id);
    return sum + (p.precio * i.qty);
  }, 0);
  document.getElementById("carritoTotal").textContent = "$" + total.toFixed(2) + " MXN";
  
  document.getElementById("carritoBody").innerHTML = carrito.map(i => {
    let p = PRODUCTOS.find(x => x.id === i.id);
    return `
      <div class="item-carrito">
        <span>${p.nombre} (x${i.qty})</span>
        <div style="display:flex;align-items:center;">
          <b>$${(p.precio * i.qty).toFixed(2)}</b>
          <button class="btn-eliminar" onclick="eliminarDelCarrito('${p.id}')">🗑️</button>
        </div>
      </div>`;
  }).join("");
}

function abrirCarrito(){ document.getElementById("panelCarrito").classList.add("activo"); }
function cerrarCarrito(){ document.getElementById("panelCarrito").classList.remove("activo"); }

function verDetalle(id){
  let p = PRODUCTOS.find(x => x.id === id);
  document.getElementById("detalleContenido").innerHTML = `
    <div class="modal-img">${obtenerImg(p.id)}</div>
    <h3>${p.nombre}</h3>
    <p class="modal-desc">${p.desc_prod}</p>
    <p style="font-size:12px;color:#888;margin-bottom:8px;">Disponibles: <b>${p.stock}</b></p>
    <p class="modal-precio">$${p.precio} MXN</p>
    <button class="btn" onclick="agregar('${p.id}'); cerrarDetalle();" ${p.stock <= 0 ? 'disabled style="background:#ccc;cursor:not-allowed"' : ''}>Agregar al carrito</button>
  `;
  document.getElementById("modalDetalle").classList.add("activo");
}

function cerrarDetalle(){ document.getElementById("modalDetalle").classList.remove("activo"); }

function abrirPago(){
  if(carrito.length === 0){
    alert("Tu carrito está vacío.");
    return;
  }
  cerrarCarrito();
  document.getElementById("modalPago").classList.add("activo");
}

function cerrarPago(){ document.getElementById("modalPago").classList.remove("activo"); }

function irPaso2(){
  document.getElementById("p1").className = "paso";
  document.getElementById("p2").className = "paso activo";
  document.getElementById("vistaPaso1").style.display = "none";
  document.getElementById("vistaPaso2").style.display = "block";
}

async function finalizarPago(){
  if(document.getElementById("pTar").value.length < 5){
    alert("Tarjeta inválida");
    return;
  }

  try {
    const respuesta = await fetch('guardar_pedido.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        telefono: document.getElementById("pTel").value.trim(),
        detalle: carrito.map(item => ({ id: item.id, cantidad: item.qty }))
      })
    });
    const resultado = await respuesta.json();
    if(!resultado.success){
      alert(resultado.error || "No se pudo registrar el pedido.");
      return;
    }
  } catch(error) {
    alert("No se pudo conectar con el servidor para registrar el pedido.");
    return;
  }

  document.getElementById("p2").className = "paso";
  document.getElementById("p3").className = "paso activo";
  document.getElementById("vistaPaso2").style.display = "none";
  document.getElementById("vistaPaso3").style.display = "block";
  carrito = [];
  actualizarCarrito();
}

document.getElementById("buscador").addEventListener("input", renderizar);
actualizarCarrito();
renderizar();
</script>
</body>
</html>
