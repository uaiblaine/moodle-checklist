my $old = <<'OLD';
$it->indent = min($it->indent + $adjust, CHECKLIST_MAX_INDENT);
OLD
chop $old;
my $new = <<'NEW';
$it->indent += $adjust;
NEW
chop $new;
s/\Q$old\E/$new/ or die "D05 did not match";
