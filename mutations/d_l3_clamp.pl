# D_L3_clamp: a stored negative limit is read as it is.
s{return \$value === false \? \$default : max\(0, \(int\) \$value\);}{return \$value === false ? \$default : (int) \$value;};
