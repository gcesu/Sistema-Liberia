# tools/

Utilidades de desarrollo. **No se suben al servidor** — son solo para generar
cosas desde la máquina local.

## generar-links-choferes.py

Genera el PDF con el link personal de cada chofer, sacando la lista directo de
la base de datos (no de un archivo que haya que mantener al día).

Reemplaza al viejo `links-choferes.txt`, que se desactualizaba solo.

**Requiere:** `pip install reportlab`

**Flujo:**

1. Consultar la lista en el servidor y traerla en UTF-8:

   ```sql
   SELECT nombre, link_param FROM choferes
   WHERE link_param IS NOT NULL AND link_param <> ''
   ORDER BY nombre;
   ```

   El cliente `mysql` necesita `--default-character-set=utf8mb4`, si no los
   acentos salen corruptos (la base es utf8mb4 pero el cliente usa latin1 por
   defecto).

2. Guardar esa salida como `chof.tsv` junto al script.

3. `python generar-links-choferes.py` → produce `Links-Choferes.pdf`.

Los links del PDF quedan clicables. Formato:
`https://sistema.liberiaairportshuttle.com/choferes?chofer=<link_param>`
