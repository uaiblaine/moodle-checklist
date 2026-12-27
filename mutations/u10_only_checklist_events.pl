my $old = <<'OLD';
"modulename = 'checklist' AND id IN
OLD
chop $old;
my $new = <<'NEW';
"id IN
NEW
chop $new;
s/\Q$old\E/$new/ or die "U10 did not match";
