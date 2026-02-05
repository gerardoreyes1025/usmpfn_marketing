-- Script para actualizar la base de datos con los nuevos cambios

-- 1. Agregar columna fecha_entrega_real si no existe
ALTER TABLE solicitudes 
ADD COLUMN IF NOT EXISTS fecha_entrega_real DATE NULL 
COMMENT 'Fecha real de entrega cuando se marca como COMPLETADO';

-- 2. Actualizar estados antiguos a los nuevos estandarizados
UPDATE solicitudes SET estado = 'FINALIZADO' WHERE estado = 'PUBLICADO';
UPDATE solicitudes SET estado = 'PENDIENTE' WHERE estado = 'RECIBIDO';

-- 3. Crear índice para mejorar performance en consultas de estado
CREATE INDEX IF NOT EXISTS idx_estado ON solicitudes(estado);
CREATE INDEX IF NOT EXISTS idx_responsable_estado ON solicitudes(responsable_id, estado);

-- 4. Establecer fecha_entrega_real para solicitudes ya completadas que no la tengan
UPDATE solicitudes 
SET fecha_entrega_real = fecha_entrega 
WHERE estado = 'COMPLETADO' 
  AND fecha_entrega_real IS NULL;

-- Verificar los cambios
SELECT 
    'Total de solicitudes' AS descripcion,
    COUNT(*) AS cantidad
FROM solicitudes
UNION ALL
SELECT 
    CONCAT('Estado: ', estado) AS descripcion,
    COUNT(*) AS cantidad
FROM solicitudes
GROUP BY estado
ORDER BY descripcion;
