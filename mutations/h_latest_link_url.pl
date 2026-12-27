my $old = <<'OLD';
[attr.href]="CONTENT_OTHERDATA.items['<% itemid %>'].url"
OLD
chop $old;
my $new = <<'NEW';
href="<% url %>"
NEW
chop $new;
s/\Q$old\E/$new/ or die "H did not match";
