<?php
/**
 * Class Form: membangun dan menampilkan form HTML secara dinamis.
 * Tipe field: text, textarea, select, radio, checkbox, password, date, email, hidden.
 */
class Form
{
    private $fields = [];
    private $values = [];
    private $errors = [];
    private $action;
    private $submit;
    private $method;

    public function __construct($action = "", $submit = "Submit Form", $method = "POST")
    {
        $this->action = $action;
        $this->submit = $submit;
        $this->method = strtoupper($method) === "GET" ? "GET" : "POST";
    }

    /**
     * @param string $name    nama field (atribut name)
     * @param string $label   label yang ditampilkan
     * @param string $type    tipe field
     * @param array  $options pilihan (value => label) untuk select/radio/checkbox
     * @param array  $attrs   opsional: required (bool), placeholder, default
     */
    public function addField($name, $label, $type = "text", $options = [], $attrs = [])
    {
        $allowed = ["text", "textarea", "select", "radio", "checkbox",
                    "password", "date", "email", "hidden"];
        if (!in_array($type, $allowed, true)) {
            $type = "text";
        }
        $this->fields[] = [
            "name" => $name, "label" => $label, "type" => $type,
            "options" => $options, "attrs" => $attrs,
        ];
    }

    /** Isi nilai field (data lama saat edit / data POST saat validasi gagal). */
    public function setValues(array $values)
    {
        $this->values = $values;
    }

    /** Pesan kesalahan per field: ["nama_field" => "pesan"]. */
    public function setErrors(array $errors)
    {
        $this->errors = $errors;
    }

    private function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }

    private function renderInput(array $f)
    {
        $name  = $this->e($f["name"]);
        $type  = $f["type"];
        $attrs = $f["attrs"];
        $default = ($type === "checkbox") ? [] : "";
        $value = $this->values[$f["name"]] ?? ($attrs["default"] ?? $default);
        $req = !empty($attrs["required"]) ? " required" : "";
        $ph  = isset($attrs["placeholder"])
             ? ' placeholder="' . $this->e($attrs["placeholder"]) . '"' : "";
        $html = "";

        switch ($type) {
            case "textarea":
                $html = '<textarea name="' . $name . '" rows="5"' . $req . $ph . '>'
                      . $this->e(is_array($value) ? "" : $value) . '</textarea>';
                break;

            case "select":
                $html = '<select name="' . $name . '"' . $req . '>';
                foreach ($f["options"] as $v => $label) {
                    $sel = ((string)$value === (string)$v) ? " selected" : "";
                    $html .= '<option value="' . $this->e($v) . '"' . $sel . '>'
                           . $this->e($label) . '</option>';
                }
                $html .= '</select>';
                break;

            case "radio":
                foreach ($f["options"] as $v => $label) {
                    $chk = ((string)$value === (string)$v) ? " checked" : "";
                    $html .= '<label class="inline"><input type="radio" name="' . $name
                           . '" value="' . $this->e($v) . '"' . $chk . $req . '> '
                           . $this->e($label) . '</label> ';
                }
                break;

            case "checkbox":
                $checked = array_map("strval", (array)$value);
                foreach ($f["options"] as $v => $label) {
                    $chk = in_array((string)$v, $checked, true) ? " checked" : "";
                    $html .= '<label class="inline"><input type="checkbox" name="' . $name
                           . '[]" value="' . $this->e($v) . '"' . $chk . '> '
                           . $this->e($label) . '</label> ';
                }
                break;

            case "password":
                // Password sengaja tidak diisi ulang ke dalam form.
                $html = '<input type="password" name="' . $name . '"' . $req . '>';
                break;

            case "date":
            case "email":
            case "hidden":
                $html = '<input type="' . $type . '" name="' . $name . '" value="'
                      . $this->e(is_array($value) ? "" : $value) . '"' . $req . $ph . '>';
                break;

            default:
                $html = '<input type="text" name="' . $name . '" value="'
                      . $this->e(is_array($value) ? "" : $value) . '"' . $req . $ph . '>';
        }
        return $html;
    }

    public function displayForm()
    {
        echo '<form action="' . $this->e($this->action) . '" method="' . $this->method . '">';

        foreach ($this->fields as $f) {
            if ($f["type"] === "hidden") {
                echo $this->renderInput($f);
            }
        }

        echo '<table class="form-table">';
        foreach ($this->fields as $f) {
            if ($f["type"] === "hidden") {
                continue;
            }
            echo '<tr><td><label>' . $this->e($f["label"]);
            if (!empty($f["attrs"]["required"])) {
                echo ' <span class="req">*</span>';
            }
            echo '</label></td><td>' . $this->renderInput($f);
            if (!empty($this->errors[$f["name"]])) {
                echo '<div class="error">' . $this->e($this->errors[$f["name"]]) . '</div>';
            }
            echo '</td></tr>';
        }
        echo '<tr><td colspan="2"><button type="submit">'
           . $this->e($this->submit) . '</button></td></tr>';
        echo '</table></form>';
    }
}
