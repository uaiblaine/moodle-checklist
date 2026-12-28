my $old = <<'OLD';
$baseindent = $indents ? min($indents) : 0;
OLD
chop $old;
my $new = <<'NEW';
$baseindent = 0;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S11 did not match";
