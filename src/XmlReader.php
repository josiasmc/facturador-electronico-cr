<?php

/**
 * Clase para leer los comprobantes
 *
 * @package   Contica\Facturacion
 * @author    Josias Martin <josias@induso.cr>
 * @copyright 2026 Josias Martin
 * @license   https://opensource.org/licenses/MIT MIT
 * @link      https://github.com/josiasmc/facturador-electronico-cr
 */

namespace Contica\Facturacion;

use Sabre\Xml\Reader;

/**
 * Funciones especiales para leer xmls de factura electronica
 *
 */
class XmlReader extends Reader
{
    /**
     * Lector para nodos que aparecen en fila
     *
     * @param Reader $reader    The deserializer reader
     * @param string $namespace Root namespace
     *
     * @return array
     */
    public static function repeatKeyValue(Reader $reader, string $namespace)
    {
        // If there's no children, we don't do anything.
        if ($reader->isEmptyElement) {
            $reader->next();
            return [];
        }

        $values = [];

        $reader->read();
        do {
            if ($reader->nodeType === \XMLReader::ELEMENT) {
                if (
                    $namespace !== null &&
                    $reader->namespaceURI === $namespace
                ) {
                    $localName = $reader->localName;
                    $value = $reader->parseCurrentElement()["value"];
                    if (isset($values[$localName])) {
                        if (
                            \is_array($values[$localName]) &&
                            \array_key_exists(0, $values[$localName])
                        ) {
                            $values[$localName][] = $value;
                        } else {
                            $values[$localName] = [$values[$localName], $value];
                        }
                    } else {
                        $values[$localName] = $value;
                    }
                } else {
                    $clark = $reader->getClark();
                    $values[$clark] = $reader->parseCurrentElement()["value"];
                }
            } else {
                $reader->read();
            }
        } while ($reader->nodeType !== \XMLReader::END_ELEMENT);

        $reader->read();

        return $values;
    }

    /**
     * Lector para nodos key-value que pueden contener elementos repetidos
     *
     * A diferencia de \Sabre\Xml\Deserializer\keyValue, los elementos
     * indicados en $repeated se devuelven siempre en un arreglo, sin
     * importar cuantas veces aparezcan en el XML.
     *
     * @param Reader   $reader    The deserializer reader
     * @param string   $namespace Root namespace
     * @param string[] $repeated  Nombres locales de los elementos repetidos
     *
     * @return array
     */
    public static function keyValueRepeated(
        Reader $reader,
        string $namespace,
        array $repeated = [],
    ) {
        $elements = $reader->parseInnerTree();

        if (!\is_array($elements)) {
            return [];
        }

        $prefix = "{" . $namespace . "}";
        $values = [];

        foreach ($elements as $element) {
            $name = $element["name"];
            if (\is_string($name) && str_starts_with($name, $prefix)) {
                $name = substr($name, \strlen($prefix));
            }
            if (\in_array($name, $repeated, true)) {
                $values[$name][] = $element["value"];
            } else {
                $values[$name] = $element["value"];
            }
        }

        return $values;
    }

    /**
     * Lector para el campo de Codigo
     *
     * @param Reader $reader    The deserializer reader
     * @param string $namespace Root namespace
     *
     * @return mixed
     */
    public static function codigoParser(Reader $reader, string $namespace)
    {
        // If there's no children, we don't do anything.
        if ($reader->isEmptyElement) {
            $reader->next();
            return "";
        }

        $reader->read();
        $values = [];
        $text = null;

        do {
            $type = $reader->nodeType;
            if ($type === \XMLReader::TEXT || $type === \XMLReader::CDATA) {
                $text .= $reader->value;
                $reader->read();
            } elseif ($type === \XMLReader::ELEMENT) {
                $values[$reader->localName] = $reader->parseCurrentElement()[
                    "value"
                ];
            } else {
                $reader->read();
            }
        } while ($reader->nodeType !== \XMLReader::END_ELEMENT);

        $reader->read();

        return $text ?: $values;
    }
}
