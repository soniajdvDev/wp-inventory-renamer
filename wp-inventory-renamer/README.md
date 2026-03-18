# WP Inventory File Renamer

Este es un plugin para WordPress diseñado para renombrar de forma masiva archivos en tu **Biblioteca de Medios** (Media Library) basándose en un archivo de inventario en formato CSV. 

El plugin es especialmente útil cuando tienes miles de imágenes subidas con nombres genéricos (ej. `IMG_1234.jpg`) y necesitas renombrarlas para SEO o mejor organización usando un documento Excel/CSV exportado de tu ERP o sistema de gestión.

## ¿Cómo funciona la Lógica de Búsqueda?

Para que el renombrado masivo sea seguro y automatizado, el plugin cruza la información de tu CSV con tu base de datos mediante dos métodos descendentes:

1. **Búsqueda por Texto (Text Matching):**
   - El plugin toma la columna `Old_Name_Hint` y/o `Description` de tu CSV y la compara contra los títulos y nombres de archivo actuales en tu WordPress.
   - Utiliza una función de similitud de texto para encontrar el porcentaje de coincidencia. Si encuentra un archivo cuyo nombre original se parece mucho al texto indicado (más de un 60% de coincidencia), lo da por válido.

2. **Búsqueda por Imagen (Perceptual Hashing - pHash):**
   - Si la búsqueda por texto falla (no hay coincidencias fuertes), el plugin recurre a la columna `Image_Ref`.
   - El plugin toma esa imagen de referencia (puede ser una URL o una ruta) y le calcula un **Hash Perceptual** (una "huella dactilar" visual de la imagen reducida a 8x8 píxeles en blanco y negro).
   - A continuación, busca en tu Biblioteca de Medios fotos que tengan una huella dactilar visual idéntica o casi idéntica (calculando la Distancia de Hamming). Esto significa que **detectará la misma foto aunque esté en otra resolución, recortada o con otra compresión**.

3. **Renombrado Seguro del Archivo:**
   - Una vez que encuentra la imagen correcta en WP, la renombra usando los datos de la columna `New_Name`.
   - Modifica el archivo físico en el servidor de forma segura (añadiendo sufijos si el nombre ya existe para no sobrescribir) y **actualiza la base de datos de WordPress** (el `guid`, el `post_title` y los metadatos) para que las URL de las imágenes en tu web sigan funcionando y se regeneren las miniaturas.

---

## ¿Cómo Probarlo?

### Paso 1: Instalación
Dado que el plugin está en tu carpeta local (Desktop):
1. Ve a tu carpeta `c:\Users\LENOVO\Desktop\Dekeva Projects\pluggin\wp-inventory-renamer`.
2. Comprime todo el contenido de la carpeta en un archivo `.zip` (ej. `wp-inventory-renamer.zip`).
3. Ve a tu panel de WordPress -> Plugins -> Añadir nuevo -> Subir plugin.
4. Sube el `.zip` y actívalo.

### Paso 2: Preparar el CSV de prueba
En la carpeta encontrarás un archivo llamado `sample-inventory.csv`. Ábrelo con Excel o el Bloc de Notas. La estructura debe ser exactamente así de sencilla (separado por comas):

```csv
Image_Ref,Old_Name_Hint,New_Name,Description
https://tu-web.com/fotos/prueba1.jpg,coche_rojo,ferrari_rojo_2026,Un coche deportivo
,paisaje_montana,montana_pirineos,Foto de los pirineos
```
*Nota: La primera fila siempre deben ser los encabezados en inglés: `Image_Ref,Old_Name_Hint,New_Name,Description`.*

### Paso 3: Ejecutar en Modo Prueba (Dry Run)
1. En tu menú lateral izquierdo de WordPress, ve a **Medios > Inventory Renamer**.
2. Sube tu archivo CSV en el formulario.
3. Asegúrate de que el "**Processing Mode**" esté marcado en **Dry Run**.
4. Dale a procesar. El plugin analizará las filas fila por fila por AJAX, buscará las imágenes en tu WP y te mostrará una tabla con lo que haría, el porcentaje de seguridad (*Confidence*) y si las encontraría por imagen o por texto, **pero sin cambiar nada realmente**.

### Paso 4: Renombrado Real (Live)
Si la tabla del Dry Run te muestra coincidencias lógicas:
1. Vuelve a subir el CSV.
2. Selecciona **Live (Actually rename files)**.
3. Haz clic en procesar. Las imágenes se renombrarán físicamente y los enlaces internos de WP se actualizarán automáticamente.

### Prueba rápida del código matemático (Hash Perceptual)
Si quieres probar matemáticamente que el plugin es capaz de "ver" que dos imágenes son iguales:
- Desde tu consola o terminal (si tienes PHP instalado localmente), navega a la carpeta del plugin.
- Ejecuta `php test-phash.php`. 
- El script creará dos cuadrados rojos, generará su Hash visual, los comparará y te dirá si ha detectado que son la misma imagen independientemente de diferencias menores.
