my $old = <<'OLD';
$item->indent = max(0, min((int)$indent, CHECKLIST_MAX_INDENT));
OLD
chop $old;
my $new = <<'NEW';
$item->indent = min((int)$indent, CHECKLIST_MAX_INDENT);
NEW
chop $new;
s/\Q$old\E/$new/ or die "D06 did not match";
