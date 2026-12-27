my $old = <<'OLD';
return (int)$pair->item;
OLD
chop $old;
my $new = <<'NEW';
return (int)$pair->item + 1;
NEW
chop $new;
s/\Q$old\E/$new/ or die "J08 did not match";
