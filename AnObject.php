<?php
namespace atf\core;

// File AnObject.php defines a class to act as ancestor to all other classes.
//
// Copyright (c) 2007-2023 Andrew Fisher, WeybridgePC
// Contact the author and copyright holder at http://www.atf.me.uk/
//

// =======================================================================================
// C l a s s   A n O b j e c t
// ===========================
// This class at the root of the class hierarchy just ensures that an exception is raised
// if we ever refer to an undeclared object property.
class AnObject
{ 
    /* Class static variable noting whether the style and script elements needed
     * to support debug have been written.
     */
    private static $debugSupportWritten = false;

    /** Called when any attempt is made to set an undeclared property; this method
     * will cause an error message and an exception.
     * PHP will complain about reading undefined properties or executing undefined
     * methods, so we don't need to define a magic method for those.
     *
     * @param string $name  the (undeclared) property being set.
     * @param mixed $v  the value to which the named property is being set.
     */
    public function __set($name, $v)
    {
        $trace = debug_backtrace();
        $caller = $trace[0];
        echo "Attempt to set ", get_class($this), "->$name in line {$caller['line']} of {$caller['file']}<br/>\n";
        throw new \Exception("Attempt to set " . get_class($this) . "->$name");
    }

    /** @var int[] array of identifiers of objects which have been (or soon will
     * be) written into the current value browser.
     */
    private static $debugObjectIds = array();

    private static $debugId = 0;

    /* Replacement for var_dump writing call location and drill-downable value.
     *
     * Simple values will be written in much the same way that "echo" would write them,
     * but for complex values such as arrays or objects, the method writes html
     * and JavaScript which initially displays as a brief form but which the user
     * can expand to see elements and properties as desired.
     *
     * @param mixed $v  the value to the written
     * @param int $depth  the maximum depth of recursion to allow for arrays and
     *           objects.  Although the user will initially see only a simple value
     *           such as "Array[14]" the generated HTML will contain all the detail
     *           down to the specified depth, which could result in large output.
     */
    public static function debug($v = null, $depth = 0)
    {
        if (!self::$debugSupportWritten) {
            echo <<<endText
                <style>
                .debug div {text-align:left; padding-left:2em;}
                .debug .contracted div {display:none;}
                .debug .expanded > .trigger > .more {display:none;}
                .debug .arrayKey, .debug .propertyName {font-weight:bold;}
                </style>
                <script>
                function debugToggleAll( e ) {
                    var div = e.target.parentElement;
                    if (div.tagName == 'SPAN') div = div.parentElement;
                    var className = div.className;
                    var newClassName = className == 'expanded' ? 'contracted' : 'expanded';
                    var itemsToToggle = div.getElementsByClassName( className );
                    for (var i = 0; i < itemsToToggle.length; i++) {
                        itemsToToggle[i].className = newClassName;
                    }
                    div.className = newClassName;
                    e.preventDefault();
                }
                function debugToggle( e ) {
                    var div = e.target.parentElement;
                    if (div.tagName == 'SPAN') div = div.parentElement;
                    if (div.className == 'expanded') {
                        div.className = 'contracted';
                    } else {
                        div.className = 'expanded';
                    }
                    e.preventDefault();
                }
                function debugToggleLink( e ) {
                    var span = e.target;
                    var targetId = span.dataset.target;
                    var target = document.getElementById( targetId ).parentElement;
                    var node = target;
                    while (node.className != "debug") {
                        if (node.className == "contracted")
                            node.className = 'expanded';
                        node = node.parentElement;
                    }
                    target.scrollIntoView({behavior:"smooth"});
                }

                function debugInit( e ) {
                   var triggers = document.getElementsByClassName( 'trigger' );
                   for (var i = 0; i < triggers.length; i++) {
                       var span = triggers[i];
                       span.addEventListener( 'click', debugToggle );
                       span.addEventListener( 'contextmenu', debugToggleAll );
                  }
                   var links = document.getElementsByClassName( 'triggerlink' );
                   for (var i = 0; i < links.length; i++) {
                       var span = links[i];
                       span.addEventListener( 'click', debugToggleLink );
                  }
                }
                window.addEventListener( 'load', debugInit );
                </script>
            endText;
            self::$debugSupportWritten = true;
        }
        $t = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
        self::$debugObjectIds = array();
        self::$debugId++;
        echo "<div class=debug><div class=contracted>";
        echo basename($t[0]['file']) . ' line ' . $t[0]['line'] . "<br/>\n";
        self::writeValueInDebug($v, $depth);
        echo "</div></div>\n";
        self::$debugObjectIds = null; // Just freeing up memory
    }

    /** Write a link to an object already output elsewhere in this call to "debug"
     *
     * The output takes the form of a SPAN element of class triggerlink: the
     * JavaScript function debugInit will give this a click handler which expands
     * and navigates to the appropriate object description.
     *
     * @param object $v
     */
    private static function writeValueLinkInDebug($v)
    {
        $id = spl_object_id($v);
        $targetId = "vb-" . self::$debugId . "-$id";
        echo "<span class=triggerlink data-target=$targetId>object(",
                     get_class($v), ":$id)";
        if (method_exists($v, "__toString")) {
            $s = (string) $v;
            if (strlen($s) > 20) $s = substr($s, 0, 20);
            echo ' ', htmlspecialchars($s);
        }
        echo " see above</span>";
    }

    /**
     * @param int[] $siblings  array of objects which appear as siblings (i.e.
     * elements in the same array or properties in the same object) of this
     * value or an ancestor of this value.
     */
    private static function writeValueInDebug($v, $depth)
    {
        if ($v === null) {
            echo "null";
        } elseif (!isset($v)) {
            echo "**unset**";
        } elseif (is_string($v)) {
            echo '"', htmlspecialchars($v), '"';
            // echo '"', str_replace(['"'], ['\"'], $v), '"';
        } elseif (is_numeric($v)) {
            echo $v;
        } elseif (is_bool($v)) {
            if ($v) echo "true";
            else echo "false";
        } elseif (is_array($v)) {
            $myValueBrowserObjectIds = self::$debugObjectIds;
            if (count($v)) echo "<span class=trigger>";
            echo "array[", count($v), "]";
            if ($depth == 1) return;
            if (count($v)) echo "<span class=more> ...</span></span>";
            // Scan elements looking for objects and noting their Ids.
            foreach ($v as $kv) {
                if (is_object($kv))
                    self::$debugObjectIds[spl_object_id($kv)] = true;
            }
            // Now write each element in turn
            foreach ($v as $k => $kv) {
                echo "<div class=contracted>";
                echo "<span class=arrayKey>$k</span> => ";
                if (is_object($kv)) {
                    $kid = spl_object_id($kv);
                    if (array_key_exists($kid, $myValueBrowserObjectIds)) {
                        self::writeValueLinkInDebug($kv);
                    } else {
                        self::writeValueInDebug($kv, $depth - 1);
                        $myValueBrowserObjectIds[$kid] = true;
                    }
                } else {
                    self::writeValueInDebug($kv, $depth - 1);
                }
                echo "</div>\n";
            }
        } elseif (is_object($v)) {
            $myValueBrowserObjectIds = self::$debugObjectIds;
            $id = spl_object_id($v);
            $targetId = "vb-" . self::$debugId . "-$id";
            self::$debugObjectIds[$id] = true; // Note we have seen this object
            echo "<span id=$targetId class=trigger>object(", get_class($v), ":$id)";
            if (method_exists($v, "__toString")) {
                $s = (string) $v;
                if (strlen($s) > 20) $s = substr($s, 0, 20);
                echo ' ', htmlspecialchars($s);
            } elseif (is_a($v, "DateTime")) {
                echo $v->format( ' r' );
                return;
            }
            if ($depth == 1) return;
            echo "<span class=more> ...</span></span>";
            $reflection = new \ReflectionObject($v);
            $properties = $reflection->getProperties();
            usort($properties, fn($a, $b) => $a->getName() <=> $b->getName());
            foreach ($properties as $property) {
                if ($property->isStatic()) continue; // Ignore static properties
                echo "<div class=contracted>";
                if ($property->isPublic()) echo "public ";
                elseif ($property->isProtected()) echo "protected ";
                elseif ($property->isPrivate()) echo "private ";
                echo "<span class=propertyName>{$property->getName()}</span>";
                if (!$property->isPublic()) $property->setAccessible(true);
                echo " = ";
                if ($property->isInitialized($v)) {
                    $pv = $property->getValue($v);
                    if (is_object($pv)) {
                        $pvid = spl_object_id($pv);
                        if (array_key_exists($pvid, $myValueBrowserObjectIds)) {
                            self::writeValueLinkInDebug($pv);
                        } else {
                            self::writeValueInDebug($pv, $depth - 1);
                            $myValueBrowserObjectIds[$pvid] = true;
                        }
                    } else {
                        self::writeValueInDebug($pv, $depth - 1);
                    }
                }
                else echo "**unset**";
                echo "</div>\n";
            }
        } else {
            echo "Unknown value type";
        }
    }

    /** Converts an arbitrary value into an HTML-safe string.
     *
     * For example a string under 50 characters long would be returned in double
     * quotes and with things like > escaped as &gt; a boolean would be returned
     * as true or false; an Array as the word Array followed by the first couple
     * of elements in brackets.
     *
     * @param mixed $value  the value to be converted.
     * @param int $maxDepth  the maximum depth to recurse into arrays.
     *           If the depth is zero then just the length of an array is given,
     *           otherwise the first two elements may be listed, .
     */
    protected function debugString( $value, $maxDepth = 1 )
    {
        if ($value === null) return "null";
        if (is_string($value)) {
            if (strlen($value) > 50)
                return '"' . htmlspecialchars(substr( $value, 0, 47 )) . '"...';
            return '"' . htmlspecialchars( $value ) . '"';
        }
        if (is_integer($value)) return $value;
        if (is_float($value)) return "float $value";
        if (is_bool($value)) {
            if ($value) return 'true'; else return 'false';
        }
        if (is_array($value)) {
            $len = count($value);
            $s = 'Array(';
            if ($maxDepth <= 0) {
                return $s . $len . ')';
            } else {
                reset( $value );
                if ($len > 0) {
                    if (key($value) !== 0) $s .= self::debugString( key($value), 0 ) . '=>';
                    $s .= self::debugString( current($value), 0 );
                }
                if ($len > 1) {
                    $s .= ',';
                    next( $value );
                    if (key($value) !== 1) $s .= self::debugString( key($value), 0 ) . '=>';
                    $s .= self::debugString( current($value), 0 );
                }
                if ($len > 2) $s .= ',...' . ($len-2) . ' more';
                return $s . ')';
            }
        }
        if (is_object($value)) {
            if (get_class($value) == 'DateTime') return $value->format( 'j-M-Y H:i:sP' );
            if (method_exists($value, 'myDebugString')) {
                return $value->myDebugString();
            }
            if (method_exists($value,'__toString')) {
                $s = (string) $value;
                if (strlen($s) > 50) $s = substr( $s, 0, 47 ) . "...";
                return get_class($value) . ':' . htmlspecialchars( $s );
            }
            return get_class($value);
        }
        ob_start();
        var_dump( $value );
        $value = "Unknown item: " . ob_get_contents();
        ob_end_clean();
        return $value;
    }
}
