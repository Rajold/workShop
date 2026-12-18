
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Control de Calidad - Taller de Motos</title>

<style>
:root {
    --primary: #172554;
    --secondary: #2563eb;
    --success: #16a34a;
    --danger: #dc2626;
    --warning: #d97706;
    --background: #f1f5f9;
    --white: #ffffff;
    --text: #1e293b;
    --border: #cbd5e1;
}

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--text);
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 950px;
    margin: auto;
}

.header {
    background: var(--primary);
    color: white;
    padding: 25px;
    border-radius: 12px;
    text-align: center;
    margin-bottom: 20px;
}

.header h1 {
    margin: 0 0 8px;
    font-size: 25px;
}

.header p {
    margin: 0;
    color: #cbd5e1;
}

.card {
    background: var(--white);
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 2px 8px #0000000d;
}

h2 {
    font-size: 19px;
    color: var(--primary);
    border-bottom: 2px solid var(--border);
    padding-bottom: 10px;
    margin-top: 0;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 13px;
    margin-bottom: 6px;
}

input, textarea, select {
    width: 100%;
    padding: 11px;
    border: 1px solid var(--border);
    border-radius: 7px;
    font-size: 14px;
}

textarea {
    resize: vertical;
}

.item {
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
}

.item-title {
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 10px;
}

.options {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.options label {
    margin: 0;
    flex: 1;
    min-width: 90px;
    cursor: pointer;
}

.options input {
    display: none;
}

.options span {
    display: block;
    text-align: center;
    padding: 9px 5px;
    border-radius: 6px;
    background: #e2e8f0;
    color: #334155;
}

.options input:checked + span.ok {
    background: var(--success);
    color: white;
}

.options input:checked + span.fail {
    background: var(--danger);
    color: white;
}

.options input:checked + span.pending {
    background: var(--warning);
    color: white;
}

.progress-container {
    background: #e2e8f0;
    height: 12px;
    border-radius: 20px;
    overflow: hidden;
    margin: 12px 0;
}

.progress-bar {
    background: var(--success);
    height: 100%;
    width: 0%;
    transition: 0.3s;
}

.stats {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 13px;
}

.status {
    font-weight: bold;
    padding: 14px;
    border-radius: 8px;
    margin-top: 15px;
    text-align: center;
    background: #e2e8f0;
}

.status.approved {
    background: #dcfce7;
    color: #166534;
}

.status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.status.pending {
    background: #fef3c7;
    color: #92400e;
}

.buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

button {
    border: none;
    padding: 13px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
    font-size: 14px;
}

.btn-primary {
    background: var(--secondary);
    color: white;
}

.btn-print {
    background: var(--success);
    color: white;
}

.btn-reset {
    background: var(--danger);
    color: white;
}

.signature {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 35px;
    margin-top: 35px;
}

.signature div {
    border-top: 1px solid #64748b;
    padding-top: 8px;
    text-align: center;
    font-size: 13px;
}

.footer {
    text-align: center;
    color: #64748b;
    font-size: 12px;
    padding: 15px;
}

@media(max-width:600px) {
    body {
        padding: 10px;
    }

    .grid, .signature {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 15px;
    }
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .container {
        max-width: 100%;
    }

    .card, .header {
        box-shadow: none;
        border: 1px solid #ccc;
        break-inside: avoid;
    }

    .buttons {
        display: none;
    }

    input, textarea, select {
        border: none;
        border-bottom: 1px solid #aaa;
        border-radius: 0;
    }

    .options span {
        border: 1px solid #aaa;
    }

    .item {
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<div class="container">

<header class="header">
    <h1>CONTROL DE CALIDAD</h1>
    <p>Inspección final de motocicletas antes de la entrega</p>
    <p><strong>SEGURIDAD • RESPONSABILIDAD • CALIDAD</strong></p>
</header>

<section class="card">
    <h2>1. Datos de la motocicleta</h2>

    <div class="grid">
        <div>
            <label>Fecha de salida</label>
            <input type="date" id="fecha">
        </div>

        <div>
            <label>Placa</label>
            <input type="text" placeholder="Número de placa">
        </div>

        <div>
            <label>Marca y modelo</label>
            <input type="text" placeholder="Marca y modelo">
        </div>

        <div>
            <label>Kilometraje</label>
            <input type="number" placeholder="Kilometraje actual">
        </div>

        <div>
            <label>Nombre del mecánico</label>
            <input type="text" placeholder="Responsable de reparación">
        </div>

        <div>
            <label>Inspector de calidad</label>
            <input type="text" placeholder="Responsable de inspección">
        </div>
    </div>
</section>

<section class="card">
    <h2>2. Avance de inspección</h2>

    <div class="progress-container">
        <div class="progress-bar" id="progress"></div>
    </div>

    <div class="stats">
        <span id="okCount">0 conformes</span>
        <span id="failCount">0 fallas</span>
        <span id="pendingCount">0 sin revisar</span>
        <span id="percentage">0%</span>
    </div>
</section>

<div id="checklist"></div>

<section class="card">
    <h2>10. Observaciones</h2>
    <textarea rows="5" placeholder="Describir fallas, novedades, trabajos pendientes o recomendaciones..."></textarea>
</section>

<section class="card">
    <h2>11. Resultado de inspección</h2>

    <select id="resultado">
        <option value="pendiente">Pendiente de inspección</option>
        <option value="aprobada">Aprobada para entrega</option>
        <option value="correccion">Pendiente de correcciones</option>
        <option value="rechazada">NO APTA para salir del taller</option>
    </select>

    <div id="status" class="status pending">
        INSPECCIÓN PENDIENTE
    </div>

    <div class="signature">
        <div>Firma del mecánico responsable</div>
        <div>Firma del inspector de calidad</div>
        <div>Firma del cliente</div>
        <div>Fecha de entrega</div>
    </div>
</section>

<section class="card">
    <h2>12. Acciones</h2>

    <div class="buttons">
        <button class="btn-primary" onclick="window.print()">
            Imprimir / Guardar PDF
        </button>

        <button class="btn-reset" onclick="limpiar()">
            Limpiar formulario
        </button>
    </div>
</section>

<footer class="footer">
    FORMATO DE CONTROL INTERNO DEL TALLER<br>
    Ninguna motocicleta debe entregarse con fallas críticas de seguridad.
</footer>

</div>

<script>

const sections = [
{
title: "3. TORNILLERÍA Y AJUSTES",
items: [
"Revisar apriete de tornillos del motor.",
"Revisar tornillos de tapas y carcasas.",
"Verificar tornillería de chasis y soportes.",
"Verificar tornillos de suspensión delantera y trasera.",
"Revisar apriete de ejes de las ruedas y sus seguros.",
"Revisar tornillos de mordazas y soportes de freno.",
"Verificar tornillería de manubrio y mandos.",
"Revisar tornillos de escape y protector de calor.",
"Verificar instalación de carenajes y tapas."
]
},
{
title: "4. FRENOS - PRIORIDAD MÁXIMA",
items: [
"Freno delantero: funcionamiento y presión correctos.",
"Freno trasero: funcionamiento y ajuste correctos.",
"Verificar recorrido y retorno de maniguetas y pedal.",
"Revisar nivel de líquido de frenos, si aplica.",
"Verificar ausencia de fugas en mangueras y conexiones.",
"Revisar pastillas o bandas de freno.",
"Verificar discos o campanas en buen estado.",
"Confirmar que las ruedas giren sin quedar frenadas.",
"Realizar prueba de frenado en zona segura."
]
},
{
title: "5. RUEDAS Y SUSPENSIÓN",
items: [
"Verificar presión de aire de ambas llantas.",
"Revisar estado y desgaste de las llantas.",
"Verificar apriete y aseguramiento de ejes.",
"Revisar rodamientos y juego de ruedas.",
"Verificar tensión y alineación de cadena, si aplica.",
"Revisar funcionamiento de suspensión delantera.",
"Revisar amortiguador trasero.",
"Verificar ausencia de ruidos o juegos anormales."
]
},
{
title: "6. MOTOR Y TRANSMISIÓN",
items: [
"Verificar nivel de aceite del motor.",
"Revisar ausencia de fugas de aceite.",
"Verificar refrigerante, si aplica.",
"Revisar funcionamiento y ruido del motor.",
"Verificar tensión y lubricación de cadena, si aplica.",
"Revisar funcionamiento del embrague.",
"Verificar cambios de marcha.",
"Revisar fugas de combustible."
]
},
{
title: "7. SISTEMA ELÉCTRICO",
items: [
"Verificar funcionamiento de luz delantera alta y baja.",
"Verificar luz trasera y luz de freno.",
"Verificar direccionales delanteras y traseras.",
"Verificar pito o bocina.",
"Verificar tablero e indicadores.",
"Verificar encendido y apagado del motor.",
"Verificar funcionamiento de batería y conexiones."
]
},
{
title: "8. MANDOS Y SEGURIDAD",
items: [
"Acelerador retorna libremente al soltarlo.",
"Maniguera de embrague funciona correctamente.",
"Manubrio gira libremente de lado a lado.",
"Pedal de cambios funciona correctamente.",
"Pata lateral y sus seguros funcionan.",
"Caballete central, si aplica, está asegurado.",
"Espejos correctamente ajustados y apretados.",
"No hay cables, mangueras o partes rozando."
]
},
{
title: "9. PRUEBA FINAL Y ENTREGA",
items: [
"Encendido y funcionamiento general comprobados.",
"Prueba de conducción realizada por personal autorizado.",
"Frenado delantero y trasero comprobados.",
"Sin ruidos, vibraciones o anomalías anormales.",
"Sin fugas después de la prueba.",
"Herramientas y elementos del taller retirados.",
"Motocicleta limpia y lista para entregar."
]
}
];

const checklist = document.getElementById("checklist");

sections.forEach((section, sectionIndex) => {

    const card = document.createElement("section");
    card.className = "card";

    const title = document.createElement("h2");
    title.textContent = section.title;
    card.appendChild(title);

    section.items.forEach((item, itemIndex) => {

        const id = `item-${sectionIndex}-${itemIndex}`;

        const div = document.createElement("div");
        div.className = "item";

        div.innerHTML = `
            <div class="item-title">${item}</div>

            <div class="options">

                <label>
                    <input type="radio" name="${id}"
                    value="ok" onchange="actualizar()">
                    <span class="ok">OK</span>
                </label>

                <label>
                    <input type="radio" name="${id}"
                    value="fail" onchange="actualizar()">
                    <span class="fail">FALLA</span>
                </label>

                <label>
                    <input type="radio" name="${id}"
                    value="pending" checked onchange="actualizar()">
                    <span class="pending">SIN REVISAR</span>
                </label>

            </div>
        `;

        card.appendChild(div);
    });

    checklist.appendChild(card);
});

function actualizar() {

    const radios = document.querySelectorAll(
        '#checklist input[type="radio"]:checked'
    );

    let ok = 0;
    let fail = 0;
    let pending = 0;

    radios.forEach(radio => {
        if(radio.value === "ok") ok++;
        if(radio.value === "fail") fail++;
        if(radio.value === "pending") pending++;
    });

    const total = radios.length;
    const porcentaje = total ? Math.round(ok / total * 100) : 0;

    document.getElementById("okCount").textContent =
        ok + " conformes";

    document.getElementById("failCount").textContent =
        fail + " fallas";

    document.getElementById("pendingCount").textContent =
        pending + " sin revisar";

    document.getElementById("percentage").textContent =
        porcentaje + "%";

    document.getElementById("progress").style.width =
        porcentaje + "%";

    validarResultado(fail, pending);
}

function validarResultado(fail, pending) {

    const select = document.getElementById("resultado");
    const status = document.getElementById("status");

    if(fail > 0) {
        select.value = "rechazada";
        status.className = "status rejected";
        status.textContent =
            "NO APTA: EXISTEN FALLAS. CORREGIR ANTES DE ENTREGAR.";

    } else if(pending > 0) {
        select.value = "pendiente";
        status.className = "status pending";
        status.textContent =
            "PENDIENTE: FALTAN PUNTOS POR INSPECCIONAR.";

    } else {
        select.value = "aprobada";
        status.className = "status approved";
        status.textContent =
            "INSPECCIÓN COMPLETA: TODOS LOS PUNTOS CONFORMES.";
    }
}

document.getElementById("resultado").addEventListener(
    "change", function() {

        const status = document.getElementById("status");

        if(this.value === "aprobada") {
            status.className = "status approved";
            status.textContent = "APROBADA PARA ENTREGA.";
        }

        if(this.value === "correccion") {
            status.className = "status pending";
            status.textContent = "PENDIENTE DE CORRECCIONES.";
        }

        if(this.value === "rechazada") {
            status.className = "status rejected";
            status.textContent = "NO APTA PARA SALIR DEL TALLER.";
        }

        if(this.value === "pendiente") {
            status.className = "status pending";
            status.textContent = "INSPECCIÓN PENDIENTE.";
        }
    }
);

function limpiar() {

    if(!confirm("¿Deseas borrar todos los datos del formulario?")) {
        return;
    }

    document.querySelectorAll("input").forEach(input => {
        if(input.type === "radio") {
            input.checked = input.value === "pending";
        } else {
            input.value = "";
        }
    });

    document.querySelectorAll("textarea").forEach(
        textarea => textarea.value = ""
    );

    document.getElementById("resultado").value = "pendiente";

    actualizar();
}

document.getElementById("fecha").value =
    new Date().toISOString().split("T")[0];

actualizar();

</script>

</body>
</html>
