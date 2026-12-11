FROM httpd:2.4-alpine

# Cache-Control: no-cache faz o navegador revalidar cada arquivo com o servidor.
# Sem isso ele segue usando o JavaScript antigo depois de reconstruir o container.
RUN sed -i 's/^#\(LoadModule headers_module\)/\1/' /usr/local/apache2/conf/httpd.conf \
    && printf '\nHeader set Cache-Control "no-cache"\n' >> /usr/local/apache2/conf/httpd.conf

COPY public/ /usr/local/apache2/htdocs/
