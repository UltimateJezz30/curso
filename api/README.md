# API de Noticias de Arquitectura

## Estructura de Archivos

```
curso/
├── api/
│   └── news.php          # API principal que obtiene noticias
├── public/
│   ├── index.html        # Interfaz de usuario
│   ├── styles.css        # Estilos
│   └── app.js            # Lógica del frontend
└── cache/
    └── news.json         # Caché de noticias (se genera automáticamente)
```

## Configuración

1. **Permisos del directorio cache:**
   - Asegúrate de que el directorio `cache/` tenga permisos de escritura (chmod 775 o 777 en Linux/Mac)
   - En Windows, verifica que el servidor web tenga permisos de escritura

2. **Requisitos PHP:**
   - PHP 7.4 o superior
   - Extensión `curl` habilitada
   - Extensión `libxml` habilitada
   - Extensión `dom` habilitada

## Uso

### Acceder a la interfaz:
```
http://localhost/curso/public/index.html
```

### Acceder directamente a la API:
```
http://localhost/curso/api/news.php
```

### Forzar actualización del caché:
```
http://localhost/curso/api/news.php?refresh=1
```

## Características

- **Caché:** Las noticias se almacenan en caché por 3 horas
- **Múltiples fuentes:** Obtiene noticias de 12 sitios web de arquitectura
- **Categorización automática:** Clasifica las noticias por categoría
- **Filtros:** Permite filtrar por categoría en el frontend
- **Vista de tarjetas y lista:** Interfaz responsive con dos modos de visualización

## Fuentes de Noticias

La API obtiene noticias de:
- ArchDaily
- Architectural Record
- ArchPaper
- Baunetz
- Architectural Digest
- Frame Web
- Metropolis Magazine
- Designboom
- Dwell
- Interior Design
- Studio Anyo
- Houzz

