<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Анализ MOEX — Swagger UI</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui.css"
          integrity="sha384-z/AtSaOHGn5MJ5auAHXUypohywlIWLBZo1jeGmhdpVIbCnFhxAH92cwdV41oyINc"
          crossorigin="anonymous">
</head>
<body>
    <div id="swagger-ui"></div>
    <p id="swagger-unavailable" hidden>
        Swagger UI не загрузился. <a href="/api/openapi.json">Открыть спецификацию OpenAPI</a>.
    </p>
    <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui-bundle.js"
            integrity="sha384-fUpRgC19yPykTqzdrUbdAg8NTiu16NEKf9U12J+IJWCg8/1mEI8f2+PEIz60Wyd+"
            crossorigin="anonymous"></script>
    <script>
        if (typeof SwaggerUIBundle === 'function') {
            SwaggerUIBundle({
                url: '/api/openapi.json',
                dom_id: '#swagger-ui',
                deepLinking: true,
                validatorUrl: null,
            });
        } else {
            document.getElementById('swagger-unavailable').hidden = false;
        }
    </script>
</body>
</html>
