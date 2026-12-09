# A_S15: read any stored value as a boolean (the earlier draft).
s{return \$default \? \(string\)\$value !== \x270\x27 : \(string\)\$value === \x271\x27;}{return (bool)\$value;};
