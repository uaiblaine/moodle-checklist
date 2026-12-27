my $old = <<'OLD';
max(min((int)($line->indent), CHECKLIST_MAX_INDENT), 0)
OLD
chop $old;
my $new = <<'NEW';
(int)($line->indent)
NEW
chop $new;
s/\Q$old\E/$new/ or die "M06 did not match";
